<?php

namespace App\Services;

use App\Models\Pago;
use App\Models\Reclamo;
use App\Models\User;
use App\Models\Villa;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * What the administration does to the link between a person and a villa
 * (RF-US-17, RF-US-21). The reason is kept in the audit trail. The panel will call these.
 */
class GestionVinculos
{
    use ExigeAdministrador;

    public const MOTIVO_VILLA = 'Villa desvinculada';

    public const MOTIVO_CUENTA = 'Cuenta desactivada';

    public function __construct(
        private readonly Bitacora $bitacora,
        private readonly GestionReclamos $reclamos,
        private readonly GestionCobros $cobros,
    ) {
    }

    /** Frees the villa for a new invitation; the owner's account closes only when it was the last villa. */
    public function desvincularVilla(User $actor, Villa $villa, string $motivo): void
    {
        $this->exigirAdministrador($actor);
        $motivo = $this->motivo($motivo);

        DB::transaction(function () use ($actor, $villa, $motivo): void {
            Villa::query()->whereKey($villa->id)->lockForUpdate()->firstOrFail();
            $vinculo = DB::table('villa_ownerships')->where('villa_id', $villa->id)->whereNull('ended_at')->first();
            if ($vinculo === null) {
                throw ValidationException::withMessages(['villa' => 'Esta villa no tiene un propietario registrado.']);
            }
            $this->cerrar($actor, $vinculo, self::MOTIVO_VILLA, $motivo);

            if (! DB::table('villa_ownerships')->where('user_id', $vinculo->user_id)->whereNull('ended_at')->exists()) {
                $this->desactivar($actor, User::query()->lockForUpdate()->findOrFail($vinculo->user_id), $motivo);
            }
        });
    }

    /** The person cannot sign in again and every villa is unlinked. */
    public function desactivarCuenta(User $actor, User $residente, string $motivo): void
    {
        $this->exigirAdministrador($actor);
        $motivo = $this->motivo($motivo);

        DB::transaction(function () use ($actor, $residente, $motivo): void {
            $cuenta = User::query()->lockForUpdate()->findOrFail($residente->id);
            if (DB::table('user_roles')->where('user_id', $cuenta->id)->exists()) {
                throw ValidationException::withMessages(['cuenta' => 'Las cuentas del panel no se desactivan desde aquí.']);
            }
            if ($cuenta->deactivated_at !== null) {
                throw ValidationException::withMessages(['cuenta' => 'Esta cuenta ya está desactivada.']);
            }
            $vinculos = DB::table('villa_ownerships')->where('user_id', $cuenta->id)->whereNull('ended_at')->orderBy('villa_id')->get();
            foreach ($vinculos as $vinculo) {
                Villa::query()->whereKey($vinculo->villa_id)->lockForUpdate()->firstOrFail();
                $this->cerrar($actor, $vinculo, self::MOTIVO_CUENTA, $motivo);
            }
            $this->desactivar($actor, $cuenta, $motivo);
        });
    }

    /** Ends one link; open claims and payments under review of the villa are rejected with the effect reason. */
    private function cerrar(User $actor, object $vinculo, string $efecto, string $motivo): void
    {
        DB::table('villa_ownerships')->where('id', $vinculo->id)->update(['ended_at' => now()]);

        Reclamo::query()->where('villa_id', $vinculo->villa_id)->whereNotIn('estado', Reclamo::FINALES)->orderBy('id')->get()
            ->each(fn (Reclamo $reclamo) => $this->reclamos->rechazar($actor, $reclamo, $efecto));
        Pago::query()->where('villa_id', $vinculo->villa_id)->where('estado', Pago::EN_REVISION)->orderBy('id')->get()
            ->each(fn (Pago $pago) => $this->cobros->rechazar($actor, $pago, $efecto));

        $this->bitacora->registrar(
            $actor->id,
            'villa.desvinculada',
            'villa',
            $vinculo->villa_id,
            ['user_id' => $vinculo->user_id],
            ['motivo' => $motivo, 'efecto' => $efecto],
        );
    }

    private function desactivar(User $actor, User $cuenta, string $motivo): void
    {
        $cuenta->forceFill(['deactivated_at' => now()])->save();
        $cuenta->tokens()->delete();
        $this->bitacora->registrar($actor->id, 'cuenta.desactivada', 'user', $cuenta->id, ['deactivated_at' => null], ['motivo' => $motivo]);
    }

    private function motivo(string $motivo): string
    {
        $motivo = trim($motivo);
        Validator::make(['motivo' => $motivo], ['motivo' => ['required', 'string', 'max:1000']], [
            'motivo.*' => 'Escribe el motivo, hasta 1000 caracteres.',
        ])->validate();

        return $motivo;
    }
}
