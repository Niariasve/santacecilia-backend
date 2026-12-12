<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RegistrarPago
{
    private const ORDEN = 'Marca cargos pendientes o vencidos, empezando por el más antiguo. Revisa tu estado de cuenta.';

    public function __construct(
        private readonly EstadoDeCuenta $cuenta,
        private readonly Alicuotas $alicuotas,
        private readonly Bitacora $bitacora,
    ) {
    }

    /**
     * The caller has already checked that the villa belongs to the resident.
     *
     * @param array<int, int> $cargos
     */
    public function __invoke(User $residente, int $villaId, string $tipo, array $cargos, UploadedFile $comprobante): Pago
    {
        // Fingerprint of the original bytes, to flag reused receipts (RF-AL-07).
        $huella = hash_file('sha256', $comprobante->getRealPath());
        $ruta = $comprobante->store('comprobantes', Pago::DISK);
        abort_if($ruta === false, 503, 'No pudimos guardar el comprobante. Inténtalo de nuevo.');

        try {
            return DB::transaction(function () use ($residente, $villaId, $tipo, $cargos, $huella, $ruta): Pago {
                // One payment at a time per villa, so a charge cannot be covered twice.
                Villa::query()->whereKey($villaId)->lockForUpdate()->first();
                $marcados = collect($cargos)->sort()->values()->all();
                $antiguos = $this->cuenta->cargosVisibles($villaId, $residente)->whereIn('estado', Cargo::POR_PAGAR)
                    ->orderBy('generado_en')->orderBy('id')->limit(count($marcados))->pluck('id')->all();
                if (collect($antiguos)->sort()->values()->all() !== $marcados) {
                    throw ValidationException::withMessages(['cargos' => self::ORDEN]);
                }
                $pago = Pago::query()->create([
                    'villa_id' => $villaId, 'user_id' => $residente->id, 'tipo' => $tipo, 'ruta_comprobante' => $ruta,
                    'huella' => $huella, 'estado' => Pago::EN_REVISION, 'enviado_en' => now(),
                    'plazo_horas' => $this->alicuotas->ajuste('plazo_validacion_horas'),
                ]);
                $pago->cargos()->attach($antiguos);
                Cargo::query()->whereKey($antiguos)->update(['estado' => Cargo::EN_REVISION]);
                $this->bitacora->registrar($residente->id, 'pago.registrado', 'pago', $pago->id, nuevo: [
                    'villa_id' => $villaId, 'cargos' => $antiguos, 'estado' => Pago::EN_REVISION,
                ]);

                return $pago;
            });
        } catch (\Throwable $exception) {
            Storage::disk(Pago::DISK)->delete($ruta);

            throw $exception;
        }
    }
}
