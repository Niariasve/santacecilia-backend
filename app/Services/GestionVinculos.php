<?php

namespace App\Services;

use App\Models\Pago;
use App\Models\Reclamo;
use App\Models\User;
use App\Models\Villa;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

    public const MOTIVO_ELIMINADA = 'Cuenta eliminada';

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

    /**
     * The resident deletes their own account (docs/decisiones/011): every villa is
     * unlinked as in a deactivation and the personal data is anonymized. Claims,
     * payments and invoices stay with the villa. Returns the photo to delete
     * once the transaction commits.
     */
    public function eliminarCuenta(User $residente): ?string
    {
        return DB::transaction(function () use ($residente): ?string {
            $cuenta = User::query()->lockForUpdate()->findOrFail($residente->id);
            if (DB::table('user_roles')->where('user_id', $cuenta->id)->exists()) {
                throw ValidationException::withMessages(['cuenta' => 'Las cuentas del panel no se eliminan desde la app.']);
            }
            if ($cuenta->deactivated_at !== null) {
                throw ValidationException::withMessages(['cuenta' => 'Esta cuenta ya está desactivada.']);
            }
            $vinculos = DB::table('villa_ownerships')->where('user_id', $cuenta->id)->whereNull('ended_at')->orderBy('villa_id')->get();
            foreach ($vinculos as $vinculo) {
                Villa::query()->whereKey($vinculo->villa_id)->lockForUpdate()->firstOrFail();
                $this->cerrar($cuenta, $vinculo, self::MOTIVO_ELIMINADA, self::MOTIVO_ELIMINADA);
            }
            $this->desactivar($cuenta, $cuenta, self::MOTIVO_ELIMINADA);

            return $this->anonimizar($cuenta, $vinculos->pluck('villa_id')->all());
        });
    }

    /** @param array<int, int> $villas */
    private function anonimizar(User $cuenta, array $villas): ?string
    {
        $foto = $cuenta->profile_photo_path;
        $correoAnterior = $cuenta->email;
        $correo = "cuenta-eliminada-{$cuenta->id}@eliminada.invalid";

        $cuenta->forceFill([
            'name' => self::MOTIVO_ELIMINADA,
            'email' => $correo,
            'password' => Hash::make(Str::random(64)),
            'remember_token' => null,
            'cedula' => null,
            'phone' => null,
            'phone_normalized' => null,
            'profile_photo_path' => null,
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
            'emergency_contact_relationship' => null,
        ])->save();

        // The used invitation repeats the name, phone and email of the person.
        DB::table('villa_invitations')->whereIn('villa_id', $villas)->whereNotNull('consumed_at')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($correoAnterior)])
            ->update(['name' => self::MOTIVO_ELIMINADA, 'phone' => '', 'email' => $correo]);
        DB::table('contact_change_challenges')->where('user_id', $cuenta->id)->delete();
        DB::table('resident_password_reset_challenges')->where('user_id', $cuenta->id)->delete();

        $this->bitacora->registrar($cuenta->id, 'cuenta.eliminada', 'user', $cuenta->id, null, [
            'motivo' => self::MOTIVO_ELIMINADA,
            'villas' => $villas,
        ]);

        return $foto;
    }

    /** Ends one link; open claims and payments under review of the villa are rejected with the effect reason. */
    private function cerrar(User $actor, object $vinculo, string $efecto, string $motivo): void
    {
        DB::table('villa_ownerships')->where('id', $vinculo->id)->update(['ended_at' => now()]);

        Reclamo::query()->where('villa_id', $vinculo->villa_id)->whereNotIn('estado', Reclamo::FINALES)->orderBy('id')->get()
            ->each(fn (Reclamo $reclamo) => $this->reclamos->rechazarPorDesvinculo($actor, $reclamo, $efecto));
        Pago::query()->where('villa_id', $vinculo->villa_id)->where('estado', Pago::EN_REVISION)->orderBy('id')->get()
            ->each(fn (Pago $pago) => $this->cobros->rechazarPorDesvinculo($actor, $pago, $efecto));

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
