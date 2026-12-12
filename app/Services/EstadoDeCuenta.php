<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EstadoDeCuenta
{
    public function __construct(private readonly Alicuotas $alicuotas)
    {
    }

    /**
     * Charges this owner may see and pay: nothing generated before a previous
     * owner left (docs/decisiones/002).
     *
     * @return Builder<Cargo>
     */
    public function cargosVisibles(int $villaId, User $residente): Builder
    {
        $corte = DB::table('villa_ownerships')->where('villa_id', $villaId)
            ->where('user_id', '!=', $residente->id)->max('ended_at');

        return Cargo::query()->where('villa_id', $villaId)->when($corte, fn ($query) => $query->where('generado_en', '>', $corte));
    }

    public function de(int $villaId, User $residente): array
    {
        $cargos = $this->cargosVisibles($villaId, $residente)->with('factura')->orderByDesc('generado_en')->orderByDesc('id')->get();
        $pagos = DB::table('cargos_pago')->whereIn('cargo_id', $cargos->modelKeys())
            ->join('pagos', 'pagos.id', '=', 'cargos_pago.pago_id')->where('pagos.user_id', $residente->id)
            ->orderBy('pagos.id')->pluck('pagos.id', 'cargos_pago.cargo_id');
        $deuda = $cargos->where('estado', '!=', Cargo::PAGADA);

        return [
            'saldo_pendiente' => (int) $deuda->sum('valor'),
            'en_revision' => (int) $deuda->where('estado', Cargo::EN_REVISION)->sum('valor'),
            'plazo_validacion_horas' => $this->alicuotas->ajuste('plazo_validacion_horas'),
            'cargos' => $cargos->map(fn (Cargo $cargo): array => $this->cargo($cargo) + ['pago_id' => $pagos[$cargo->id] ?? null])->all(),
            'proximo_cargo' => $this->proximo($villaId),
        ];
    }

    public function cargo(Cargo $cargo): array
    {
        return [
            'id' => $cargo->id,
            'tipo' => $cargo->tipo,
            'concepto' => $cargo->nombre(),
            'periodo' => $cargo->periodo->toDateString(),
            'valor' => $cargo->valor,
            'vence_en' => $cargo->vence_en->toIso8601String(),
            'estado' => $cargo->estadoActual(),
            'pagada_en' => $cargo->pagado_en?->toIso8601String(),
            'factura' => $cargo->factura === null ? null : [
                'numero' => $cargo->factura->numero,
                'fecha_emision' => $cargo->factura->fecha_emision->toDateString(),
                'tiene_xml' => $cargo->factura->ruta_xml !== null,
            ],
        ];
    }

    public function pago(Pago $pago): array
    {
        $cargos = $pago->cargos()->with('factura')->get();

        return [
            'id' => $pago->id,
            'villa_id' => $pago->villa_id,
            'tipo' => $pago->tipo,
            'estado' => $pago->estado,
            'enviado_en' => $pago->enviado_en->toIso8601String(),
            'decidido_en' => $pago->decidido_en?->toIso8601String(),
            'motivo' => $pago->motivo,
            'total' => (int) $cargos->sum('valor'),
            'plazo_validacion_horas' => $this->alicuotas->ajuste('plazo_validacion_horas'),
            'comprobante' => Archivos::enlace($pago->ruta_comprobante),
            'cargos' => $cargos->map($this->cargo(...))->all(),
        ];
    }

    /** The next month not generated yet, with today's values. */
    private function proximo(int $villaId): array
    {
        $mes = now(Alicuotas::ZONA)->startOfMonth();
        while (Cargo::query()->where('villa_id', $villaId)->where('tipo', Cargo::ALICUOTA)->whereDate('periodo', $mes->toDateString())->exists()) {
            $mes->addMonth();
        }
        $fechas = $this->alicuotas->fechas(Carbon::parse($mes->toDateString()));

        return [
            'periodo' => $fechas['periodo'],
            'valor' => $this->alicuotas->valorDe($villaId),
            'se_genera_en' => $fechas['generado_en']->toIso8601String(),
            'vence_en' => $fechas['vence_en']->toIso8601String(),
            'estimado' => true,
        ];
    }
}
