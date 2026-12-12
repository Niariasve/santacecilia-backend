<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Pago;
use App\Policies\ResidentAccess;
use App\Services\Archivos;
use App\Services\EstadoDeCuenta;
use App\Services\RegistrarPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResidentPagoController extends Controller
{
    private const UNKNOWN_VILLA = 'Elige una de tus villas.';

    public function __construct(private readonly EstadoDeCuenta $cuenta, private readonly ResidentAccess $access)
    {
    }

    public function account(Request $request, int $villa): JsonResponse
    {
        abort_unless($this->owns($request, $villa), 404, self::UNKNOWN_VILLA);

        return $this->reply(['data' => $this->cuenta->de($villa, $request->user())]);
    }

    public function bankAccounts(): JsonResponse
    {
        return $this->reply(['data' => DB::table('cuentas_bancarias')->where('activa', true)->orderBy('id')
            ->get(['id', 'banco', 'tipo', 'numero', 'titular', 'ruc'])->all()]);
    }

    public function store(Request $request, RegistrarPago $registrar): JsonResponse
    {
        $input = $request->validate(
            [
                'villa_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if (! is_numeric($value) || ! $this->owns($request, (int) $value)) {
                        $fail(self::UNKNOWN_VILLA);
                    }
                }],
                'tipo' => ['required', 'string', Rule::in(Pago::TIPOS)],
                'cargos' => ['required', 'array', 'max:60'],
                'cargos.*' => ['required', 'integer', 'distinct'],
                'comprobante' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            ],
            [
                'villa_id.*' => self::UNKNOWN_VILLA,
                'tipo.*' => 'Elige transferencia o depósito.',
                'cargos.max' => 'Marca hasta 60 cargos por pago.',
                'cargos.*' => 'Marca al menos un cargo.',
                'comprobante.required' => 'Sube la foto del comprobante.',
                'comprobante.*' => 'El comprobante debe ser una foto JPG o PNG de hasta 5 MB.',
            ],
        );
        $pago = $registrar(
            $request->user(),
            (int) $input['villa_id'],
            $input['tipo'],
            array_map(intval(...), array_values($input['cargos'])),
            $input['comprobante'],
        );

        return $this->reply(['data' => $this->cuenta->pago($pago)], 201);
    }

    public function show(Request $request, int $pago): JsonResponse
    {
        $model = Pago::query()->where('user_id', $request->user()->id)
            ->whereIn('villa_id', $this->access->villas($request->user())->select('id'))->find($pago);
        abort_if($model === null, 404, 'No encontramos este pago. Revisa tu estado de cuenta.');

        return $this->reply(['data' => $this->cuenta->pago($model)]);
    }

    public function invoice(Request $request, int $cargo): JsonResponse
    {
        $model = Cargo::query()->with('factura')->find($cargo);
        abort_if(
            $model === null || ! $this->owns($request, $model->villa_id)
                || ! $this->cuenta->cargosVisibles($model->villa_id, $request->user())->whereKey($model->id)->exists()
                || $model->factura === null,
            404,
            'La factura aún no está disponible.',
        );
        $factura = $model->factura;

        return $this->reply(['data' => [
            'numero' => $factura->numero,
            'fecha_emision' => $factura->fecha_emision->toDateString(),
            'pdf_url' => Archivos::enlace($factura->ruta_pdf),
            'xml_url' => $factura->ruta_xml === null ? null : Archivos::enlace($factura->ruta_xml),
        ]]);
    }

    private function owns(Request $request, int $villaId): bool
    {
        return $this->access->villas($request->user())->whereKey($villaId)->exists();
    }

    private function reply(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'no-store, private');
    }
}
