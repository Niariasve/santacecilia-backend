<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Factura;
use App\Models\Pago;
use App\Models\User;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The accountant's invoices: issued outside the app, one per charge (RF-AL-09/27/28). */
class GestionFacturas
{
    use ExigeAdministrador;

    private const XML_ERROR = 'No pudimos leer el XML. Sube el que entrega el SRI.';

    public function __construct(private readonly Bitacora $bitacora, private readonly Notificaciones $notificaciones)
    {
    }

    /** Charges of a month (Y-m) still without invoice. */
    public function sinFactura(User $actor, string $mes): Collection
    {
        return $this->delMes($actor, $mes)->doesntHave('factura')->get();
    }

    /** Charges of a month with their invoice, to find one to replace (RF-AL-27). */
    public function conFactura(User $actor, string $mes): Collection
    {
        return $this->delMes($actor, $mes)->has('factura')->with('factura')->get();
    }

    private function delMes(User $actor, string $mes): Builder
    {
        $this->exigirRol($actor, 'accountant');
        Validator::make(['mes' => $mes], ['mes' => ['date_format:Y-m']], ['mes.*' => 'Elige un mes.'])->validate();

        return Cargo::query()->whereDate('periodo', "{$mes}-01")->orderBy('villa_id')->orderBy('id');
    }

    /**
     * Uploads or replaces the invoice. The XML, when present, provides number and
     * date. Previous files are kept because the audit trail refers to them.
     */
    public function cargar(User $actor, Cargo $cargo, UploadedFile $pdf, ?UploadedFile $xml = null, ?string $numero = null, ?string $fecha = null): Factura
    {
        $this->exigirRol($actor, 'accountant');
        Validator::make(['pdf' => $pdf, 'xml' => $xml], [
            'pdf' => ['file', 'mimetypes:application/pdf', 'max:5120'],
            'xml' => ['nullable', 'file', 'max:1024'],
        ], ['pdf.*' => 'Sube la factura en PDF, de hasta 5 MB.', 'xml.*' => self::XML_ERROR])->validate();
        if ($xml !== null) {
            ['numero' => $numero, 'fecha' => $fecha] = $this->leerXml($xml);
        }
        Validator::make(['numero' => $numero, 'fecha_emision' => $fecha], [
            'numero' => ['required', 'string', 'max:20'],
            'fecha_emision' => ['required', 'date_format:Y-m-d'],
        ], ['numero.*' => 'Escribe el número de la factura.', 'fecha_emision.*' => 'Escribe la fecha de emisión.'])->validate();

        $rutas = [];
        try {
            $rutas['ruta_pdf'] = $this->guardar($pdf, 'pdf');
            $rutas['ruta_xml'] = $xml === null ? null : $this->guardar($xml, 'xml');

            return DB::transaction(function () use ($actor, $cargo, $numero, $fecha, $rutas): Factura {
                Cargo::query()->whereKey($cargo->id)->lockForUpdate()->firstOrFail();
                $factura = Factura::query()->where('cargo_id', $cargo->id)->first() ?? new Factura(['cargo_id' => $cargo->id]);
                $anterior = $factura->exists ? $factura->only(['numero', 'ruta_pdf', 'ruta_xml']) : null;
                $factura->fill([
                    'numero' => $numero, 'fecha_emision' => $fecha, ...$rutas, 'cargada_por' => $actor->id, 'cargada_en' => now(),
                ])->save();
                $this->bitacora->registrar(
                    $actor->id,
                    $anterior === null ? 'factura.cargada' : 'factura.reemplazada',
                    'factura',
                    $factura->id,
                    $anterior,
                    $factura->only(['numero', 'ruta_pdf', 'ruta_xml'])
                );
                $cargo->refresh();
                $propietarios = $this->notificaciones->propietariosDe($cargo);
                $this->notificaciones->enviarFactura($cargo, $factura, $propietarios, $anterior !== null);
                $this->notificaciones->avisar(
                    $propietarios,
                    'factura',
                    $anterior === null ? 'Tu factura ya está disponible' : 'Actualizamos tu factura',
                    'Puedes ver y descargar la factura de '.$cargo->nombre().'.',
                    $cargo->villa_id,
                    'cargo',
                    $cargo->id,
                );

                return $factura;
            });
        } catch (\Throwable $exception) {
            Storage::disk(Pago::DISK)->delete(array_values(array_filter($rutas)));

            throw $exception;
        }
    }

    private function guardar(UploadedFile $archivo, string $extension): string
    {
        $ruta = $archivo->storeAs('facturas', Str::random(40).".{$extension}", Pago::DISK);
        if ($ruta === false) {
            throw ValidationException::withMessages([$extension => 'No pudimos guardar el archivo. Inténtalo de nuevo.']);
        }

        return $ruta;
    }

    /**
     * SRI invoice, bare or wrapped in an authorization. Document type
     * declarations are refused, so no entity is ever expanded.
     *
     * @return array{numero: string, fecha: string}
     */
    private function leerXml(UploadedFile $archivo): array
    {
        $documento = $this->parsear((string) $archivo->get());
        if (isset($documento->comprobante)) {
            $documento = $this->parsear((string) $documento->comprobante);
        }
        $tributaria = $documento->infoTributaria;
        $serie = [(string) $tributaria?->estab, (string) $tributaria?->ptoEmi, (string) $tributaria?->secuencial];
        $emision = (string) $documento->infoFactura?->fechaEmision;
        $fecha = preg_match('#\A(\d{2})/(\d{2})/(\d{4})\z#', $emision, $partes) === 1
            && checkdate((int) $partes[2], (int) $partes[1], (int) $partes[3]);
        if (in_array('', $serie, true) || ! $fecha) {
            throw ValidationException::withMessages(['xml' => self::XML_ERROR]);
        }

        return ['numero' => implode('-', $serie), 'fecha' => Carbon::createFromFormat('d/m/Y', $emision)->toDateString()];
    }

    private function parsear(string $contenido): \SimpleXMLElement
    {
        $previo = libxml_use_internal_errors(true);
        $xml = stripos($contenido, '<!DOCTYPE') === false ? simplexml_load_string($contenido, options: LIBXML_NONET) : false;
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        // The text search misses other encodings, so ask the parsed document too.
        if ($xml === false || dom_import_simplexml($xml)->ownerDocument->doctype !== null) {
            throw ValidationException::withMessages(['xml' => self::XML_ERROR]);
        }

        return $xml;
    }
}
