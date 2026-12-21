<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\User;
use App\Models\Villa;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** What the administration does with charges and payments. The panel will call these. */
class GestionCobros
{
    use ExigeAdministrador;

    private const VALOR = ['required', 'integer', 'between:1,100000000'];

    public function __construct(
        private readonly Alicuotas $alicuotas,
        private readonly Bitacora $bitacora,
        private readonly Notificaciones $notificaciones,
    ) {
    }

    public function aprobar(User $actor, Pago $pago): void
    {
        $this->exigirAdministrador($actor);
        $this->decidir($actor, $pago, Pago::APROBADO, null, function (Cargo $cargo): void {
            $cargo->update(['estado' => Cargo::PAGADA, 'pagado_en' => now()]);
        });
    }

    public function rechazar(User $actor, Pago $pago, string $motivo): void
    {
        $this->exigirAdministrador($actor);
        $this->rechazarPorDesvinculo($actor, $pago, $motivo);
    }

    /**
     * Rejection caused by an unlink (GestionVinculos), which already checked who
     * may do it: the administration, or the resident deleting their own account.
     */
    public function rechazarPorDesvinculo(User $actor, Pago $pago, string $motivo): void
    {
        $motivo = trim($motivo);
        $this->validar(['motivo' => $motivo], ['motivo' => ['required', 'string', 'max:1000']], [
            'motivo.*' => 'Escribe el motivo del rechazo, hasta 1000 caracteres.',
        ]);
        $this->decidir($actor, $pago, Pago::RECHAZADO, $motivo, function (Cargo $cargo): void {
            $cargo->update(['estado' => $cargo->vence_en->isPast() ? Cargo::VENCIDA : Cargo::PENDIENTE]);
        });
    }

    /** Payments to review, oldest first, flagging reused receipts (RF-AL-07). */
    public function pendientes(User $actor): Collection
    {
        $this->exigirAdministrador($actor);

        return Pago::query()->where('estado', Pago::EN_REVISION)->orderBy('enviado_en')->orderBy('id')->get()
            ->map(fn (Pago $pago): array => [
                'id' => $pago->id,
                'villa_id' => $pago->villa_id,
                'user_id' => $pago->user_id,
                'enviado_en' => $pago->enviado_en,
                'total' => (int) $pago->cargos()->sum('valor'),
                'comprobante' => Archivos::enlace($pago->ruta_comprobante),
                'comprobante_repetido' => $this->comprobanteRepetido($pago),
            ]);
    }

    /** @param array<int, int> $villas */
    public function cuotaEspecial(User $actor, array $villas, string $concepto, int $valor, string $venceEl): void
    {
        $this->exigirAdministrador($actor);
        $hoy = now(Alicuotas::ZONA)->toDateString();
        $this->validar(
            ['villas' => $villas, 'concepto' => trim($concepto), 'valor' => $valor, 'vence_en' => $venceEl],
            [
                'villas' => ['required', 'array'],
                'villas.*' => ['integer', 'distinct', 'exists:villas,id'],
                'concepto' => ['required', 'string', 'max:120'],
                'valor' => self::VALOR,
                'vence_en' => ['required', 'date_format:Y-m-d', "after_or_equal:{$hoy}"],
            ],
            [
                'villas.*' => 'Elige las villas que pagan la cuota.',
                'concepto.*' => 'Escribe el concepto, hasta 120 caracteres.',
                'valor.*' => 'Escribe un valor mayor que cero.',
                'vence_en.*' => 'Elige una fecha de vencimiento de hoy en adelante.',
            ],
        );
        $vence = Carbon::createFromFormat('Y-m-d', $venceEl, Alicuotas::ZONA)->endOfDay()->utc();

        DB::transaction(function () use ($actor, $villas, $concepto, $valor, $vence): void {
            foreach ($villas as $villaId) {
                $cargo = Cargo::query()->create([
                    'villa_id' => $villaId, 'tipo' => Cargo::CUOTA_ESPECIAL, 'concepto' => trim($concepto), 'valor' => $valor,
                    'periodo' => now(Alicuotas::ZONA)->startOfMonth()->toDateString(), 'generado_en' => now(),
                    'vence_en' => $vence, 'estado' => Cargo::PENDIENTE,
                ]);
                $this->auditarCargo($actor, $cargo, 'cargo.cuota_especial');
                $this->notificaciones->avisar(
                    $this->notificaciones->propietariosDe($cargo),
                    'pago',
                    'Nueva cuota especial: '.trim($concepto),
                    'Vence el '.$vence->copy()->setTimezone(Alicuotas::ZONA)->format('d/m/Y').'. Revisa tu estado de cuenta.',
                    $villaId,
                    'cargo',
                    $cargo->id,
                );
            }
        });
    }

    /** Debt that existed before the system (docs/decisiones/007). */
    public function registrarMesPasado(User $actor, int $villaId, string $mes, int $valor): void
    {
        $this->exigirAdministrador($actor);
        $actual = now(Alicuotas::ZONA)->format('Y-m');
        $this->validar(
            ['villa' => $villaId, 'periodo' => $mes, 'valor' => $valor],
            ['villa' => ['exists:villas,id'], 'periodo' => ['required', 'date_format:Y-m', "before:{$actual}-01"], 'valor' => self::VALOR],
            ['villa.*' => 'Elige una villa registrada.', 'periodo.*' => 'Elige un mes anterior al actual.', 'valor.*' => 'Escribe un valor mayor que cero.'],
        );
        $fechas = $this->alicuotas->fechas(Carbon::createFromFormat('Y-m-d', "{$mes}-01"));

        DB::transaction(function () use ($actor, $villaId, $valor, $fechas): void {
            Villa::query()->whereKey($villaId)->lockForUpdate()->first();
            $existe = Cargo::query()->where('villa_id', $villaId)->where('tipo', Cargo::ALICUOTA)
                ->whereDate('periodo', $fechas['periodo'])->exists();
            if ($existe) {
                throw ValidationException::withMessages(['periodo' => 'Ese mes ya está registrado para la villa.']);
            }
            $cargo = Cargo::query()->create([
                'villa_id' => $villaId, 'tipo' => Cargo::ALICUOTA, 'valor' => $valor, 'estado' => Cargo::VENCIDA, ...$fechas,
            ]);
            $this->auditarCargo($actor, $cargo, 'cargo.mes_pasado');
        });
    }

    /** Changes apply to charges generated from now on (HU-AL-07). */
    public function configurar(User $actor, array $ajustes): void
    {
        $this->exigirAdministrador($actor);
        $claves = ['alicuota_valor', 'dia_generacion', 'dia_vencimiento', 'plazo_validacion_horas', 'dias_recordatorio'];
        $nuevos = array_intersect_key($ajustes, array_flip($claves));
        $actuales = DB::table('configuraciones')->whereIn('clave', $claves)->pluck('valor', 'clave')->map(fn (mixed $valor): int => (int) $valor)->all();
        $this->validar([...['dias_recordatorio' => Alicuotas::DIAS_RECORDATORIO], ...$actuales, ...$nuevos], [
            'dias_recordatorio' => ['required', 'integer', 'between:1,14'],
            'alicuota_valor' => self::VALOR,
            'dia_generacion' => ['required', 'integer', 'between:1,28'],
            'dia_vencimiento' => ['required', 'integer', 'between:1,28', 'gte:dia_generacion'],
            'plazo_validacion_horas' => ['required', 'integer', 'between:1,720'],
        ], [
            'alicuota_valor.*' => 'Escribe un valor mayor que cero.',
            'dia_generacion.*' => 'Elige un día de generación entre 1 y 28.',
            'dia_vencimiento.*' => 'El vencimiento va del 1 al 28 y no puede ser antes de la generación.',
            'plazo_validacion_horas.*' => 'Escribe el plazo en horas, de 1 a 720.',
            'dias_recordatorio.*' => 'Escribe cuántos días antes del vencimiento se recuerda el pago, de 1 a 14.',
        ]);

        DB::transaction(function () use ($actor, $nuevos, $actuales): void {
            foreach ($nuevos as $clave => $valor) {
                DB::table('configuraciones')->updateOrInsert(['clave' => $clave], ['valor' => (string) $valor]);
            }
            $this->bitacora->registrar($actor->id, 'configuracion.cambiada', 'configuracion', 0, array_intersect_key($actuales, $nuevos), $nuevos);
        });
    }

    /** Null returns the villa to the general value. */
    public function valorDeVilla(User $actor, int $villaId, ?int $valor): void
    {
        $this->exigirAdministrador($actor);
        $this->validar(
            ['villa' => $villaId, 'valor' => $valor],
            ['villa' => ['exists:villas,id'], 'valor' => ['nullable', 'integer', 'between:1,100000000']],
            ['villa.*' => 'Elige una villa registrada.', 'valor.*' => 'Escribe un valor mayor que cero.'],
        );

        DB::transaction(function () use ($actor, $villaId, $valor): void {
            $anterior = DB::table('valores_villa')->where('villa_id', $villaId)->value('valor');
            DB::table('valores_villa')->where('villa_id', $villaId)->delete();
            if ($valor !== null) {
                DB::table('valores_villa')->insert(['villa_id' => $villaId, 'valor' => $valor]);
            }
            $this->bitacora->registrar($actor->id, 'valor_villa.cambiado', 'villa', $villaId, ['valor' => $anterior], ['valor' => $valor]);
        });
    }

    /** Creates an account, or changes the fields sent for an existing one. */
    public function guardarCuenta(User $actor, array $datos, ?int $id = null): int
    {
        $this->exigirAdministrador($actor);
        $actual = [];
        if ($id !== null) {
            $actual = (array) DB::table('cuentas_bancarias')->where('id', $id)->first(['banco', 'tipo', 'numero', 'titular', 'ruc']);
            abort_if($actual === [], 404);
        }
        $datos = $this->validar([...$actual, ...$datos], [
            'banco' => ['required', 'string', 'max:60'],
            'tipo' => ['required', 'string', 'max:20'],
            'numero' => ['required', 'string', 'max:30'],
            'titular' => ['required', 'string', 'max:120'],
            'ruc' => ['required', 'string', 'regex:/\A[0-9]{10}([0-9]{3})?\z/'],
            'activa' => ['sometimes', 'boolean'],
        ], ['ruc.*' => 'Escribe un RUC o cédula de 10 o 13 números.', '*' => 'Completa todos los datos de la cuenta.']);

        return DB::transaction(function () use ($actor, $datos, $id, $actual): int {
            if ($id === null) {
                $id = DB::table('cuentas_bancarias')->insertGetId($datos);
            } else {
                DB::table('cuentas_bancarias')->where('id', $id)->update($datos);
            }
            $this->bitacora->registrar($actor->id, 'cuenta_bancaria.guardada', 'cuenta_bancaria', $id, $actual ?: null, $datos);

            return $id;
        });
    }

    /** Every villa with its unpaid charges; optionally only those with exactly that many months (RF-AL-12). */
    public function cartera(User $actor, ?int $meses = null): Collection
    {
        $this->exigirAdministrador($actor);
        $deudas = Cargo::query()->where('estado', '!=', Cargo::PAGADA)->get()->groupBy('villa_id');

        return Villa::query()->orderBy('id')->get()->map(function (Villa $villa) use ($deudas): array {
            $deuda = $deudas->get($villa->id, collect());

            return [
                'villa_id' => $villa->id,
                'etapa' => $villa->stage,
                'manzana' => $villa->block,
                'numero' => $villa->number,
                'meses_pendientes' => $deuda->where('tipo', Cargo::ALICUOTA)->count(),
                'saldo' => (int) $deuda->sum('valor'),
            ];
        })->when($meses !== null, fn (Collection $filas) => $filas->where('meses_pendientes', $meses))->values()->toBase();
    }

    /** One owner may pay several villas with one transfer; any other reuse is flagged. */
    private function comprobanteRepetido(Pago $pago): bool
    {
        return Pago::query()->where('huella', $pago->huella)->whereKeyNot($pago->id)
            ->where(fn ($query) => $query->where('user_id', '!=', $pago->user_id)->orWhere('villa_id', $pago->villa_id))
            ->exists();
    }

    private function decidir(User $actor, Pago $pago, string $estado, ?string $motivo, \Closure $aplicar): void
    {
        DB::transaction(function () use ($actor, $pago, $estado, $motivo, $aplicar): void {
            $actual = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            if ($actual->estado !== Pago::EN_REVISION) {
                throw ValidationException::withMessages(['pago' => 'Este pago ya fue revisado. Actualiza la lista de pendientes.']);
            }
            $actual->update(['estado' => $estado, 'motivo' => $motivo, 'decidido_en' => now(), 'decidido_por' => $actor->id]);
            $actual->cargos()->get()->each($aplicar);
            $this->bitacora->registrar(
                $actor->id,
                'pago.'.mb_strtolower($estado),
                'pago',
                $actual->id,
                ['estado' => Pago::EN_REVISION],
                array_filter(['estado' => $estado, 'motivo' => $motivo])
            );
            $this->notificaciones->avisar(
                $actual->user_id,
                'pago',
                $estado === Pago::APROBADO ? 'Tu pago fue aprobado' : 'Tu pago fue rechazado',
                $motivo === null ? 'Tus alícuotas pasaron a Pagada.' : Str::limit($motivo, 255),
                $actual->villa_id,
                'pago',
                $actual->id,
            );
        });
    }

    private function auditarCargo(User $actor, Cargo $cargo, string $accion): void
    {
        $this->bitacora->registrar($actor->id, $accion, 'cargo', $cargo->id, nuevo: $cargo->only(['villa_id', 'concepto', 'valor']));
    }

    private function validar(array $datos, array $reglas, array $mensajes): array
    {
        return Validator::make($datos, $reglas, $mensajes)->validate();
    }
}
