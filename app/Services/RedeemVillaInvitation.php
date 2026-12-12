<?php

namespace App\Services;

use App\Services\Sms\SmsDeliveryException;
use App\Services\Sms\SmsLimitException;
use App\Services\Sms\SmsSender;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaInvitation;
use App\Notifications\ResidentRegistrationCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RedeemVillaInvitation
{
    public const UNKNOWN_CODE = 'Este código no es válido. Revisa que esté bien escrito o pide uno nuevo a la administración.';

    public function __construct(private readonly SmsSender $sms)
    {
    }

    private const MAX_ATTEMPTS = 5;

    /** @return array{existing_account: bool, invitation: array<string, mixed>} */
    public function validateCode(string $code): array
    {
        $invitation = $this->pendingInvitation($code);
        $villa = Villa::query()->findOrFail($invitation->villa_id);

        $location = ['villa' => $villa->only(['stage', 'block', 'number'])];

        if ($this->matchingAccounts($invitation)->exists()) {
            return ['existing_account' => true, 'invitation' => $location];
        }

        return [
            'existing_account' => false,
            'invitation' => ['name' => $invitation->name, 'phone' => $invitation->phone, 'email' => $invitation->email, ...$location],
        ];
    }

    /** Links the invitation's villa to an existing account that owns its contact data. */
    public function associate(string $code, User $resident): Villa
    {
        try {
            return DB::transaction(function () use ($code, $resident): Villa {
                $villaId = VillaInvitation::query()->where('code_hash', hash('sha256', $code))->value('villa_id');

                if ($villaId !== null && Villa::query()->find($villaId)?->activeOwnerships()->where('user_id', $resident->id)->exists()) {
                    throw $this->invalidInvitation('Esta villa ya está en tu cuenta.');
                }

                $invitation = $this->pendingInvitation($code, lock: true);

                if (! $this->matchingAccounts($invitation)->whereKey($resident->id)->exists()) {
                    throw $this->invalidInvitation('Este código no coincide con un correo o teléfono verificado de tu cuenta. Pide a la administración que lo emita con esos datos.');
                }

                $now = now();
                if (VillaInvitation::query()->whereKey($invitation->id)->whereNull('consumed_at')
                    ->where('expires_at', '>', $now)->update(['consumed_at' => $now]) !== 1) {
                    throw $this->invalidInvitation();
                }

                DB::table('villa_ownerships')->insert(['villa_id' => $invitation->villa_id, 'user_id' => $resident->id, 'started_at' => $now]);
                DB::table('resident_registration_challenges')->where('villa_invitation_id', $invitation->id)->delete();

                return Villa::query()->findOrFail($invitation->villa_id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw $this->invalidInvitation('Esta villa ya tiene propietario. Comunícate con la administración.');
        }
    }

    /** RF-US-19: an existing account associates the villa instead of registering again. */
    private function rejectExistingAccount(VillaInvitation $invitation): void
    {
        if ($this->matchingAccounts($invitation)->exists()) {
            throw $this->invalidInvitation('Ya tienes una cuenta. Inicia sesión y asocia esta villa desde tu perfil.');
        }
    }

    /** @return Builder<User> */
    private function matchingAccounts(VillaInvitation $invitation): Builder
    {
        $email = mb_strtolower($invitation->email);
        $phone = ResidentPhone::normalize($invitation->phone);

        return User::query()
            ->whereNull('deactivated_at')
            ->whereNotExists(fn ($query) => $query->from('user_roles')->whereColumn('user_roles.user_id', 'users.id'))
            ->where(function (Builder $query) use ($email, $phone): void {
                $query->where(fn (Builder $byEmail) => $byEmail->whereNotNull('email_verified_at')->whereRaw('lower(email) = ?', [$email]));

                if ($phone !== null) {
                    $query->orWhere(fn (Builder $byPhone) => $byPhone->whereNotNull('phone_verified_at')->where('phone_normalized', $phone));
                }
            });
    }

    public function startChallenge(string $code, string $channel = 'email'): string
    {
        [$id, $destination, $otp] = DB::transaction(function () use ($code, $channel): array {
            $invitation = $this->pendingInvitation($code, lock: true);
            $this->rejectExistingAccount($invitation);
            $destination = $invitation->email;

            if ($channel === 'sms') {
                abort_unless($this->sms->available(), 503, 'El envío de SMS no está disponible.');
                $destination = ResidentPhone::normalize($invitation->phone);
                if ($destination === null || ! ResidentPhone::isEcuadorianMobile($destination)) {
                    throw ValidationException::withMessages(['channel' => 'El teléfono registrado no admite SMS. Usa el correo.']);
                }
            }

            $now = now();
            $existing = DB::table('resident_registration_challenges')->where('villa_invitation_id', $invitation->id);

            if ($existing->where('created_at', '>', $now->copy()->subMinute())->exists()) {
                abort(429, 'Espera un minuto antes de solicitar otro código.');
            }

            $id = (string) Str::uuid();
            $otp = sprintf('%06d', random_int(0, 999999));
            DB::table('resident_registration_challenges')->updateOrInsert(['villa_invitation_id' => $invitation->id], [
                'id' => $id,
                'channel' => $channel,
                'code_hash' => $this->otpHash($id, $otp),
                'created_at' => $now,
                'expires_at' => $now->copy()->addMinutes(5),
                'failed_attempts' => 0,
            ]);

            return [$id, $destination, $otp];
        }, 3);

        try {
            if ($channel === 'sms') {
                $this->sms->send($destination, "Santa Cecilia: tu código es {$otp}. Caduca en 5 minutos.");
            } else {
                Notification::route('mail', $destination)->notifyNow(new ResidentRegistrationCode($otp));
            }
        } catch (SmsLimitException) {
            abort(429, 'Se alcanzó el límite diario de SMS. Usa el correo.');
        } catch (TransportExceptionInterface|SmsDeliveryException) {
            abort(503, 'No se pudo confirmar el envío. Vuelve a intentarlo en un minuto.');
        }

        return $id;
    }

    public function complete(array $input): User
    {
        try {
            $resident = DB::transaction(function () use ($input): ?User {
                $invitation = $this->pendingInvitation($input['code'], lock: true);
                $this->rejectExistingAccount($invitation);
                $challenge = DB::table('resident_registration_challenges')
                    ->where('villa_invitation_id', $invitation->id)
                    ->where('id', $input['challenge_id'])
                    ->where('expires_at', '>', now())
                    ->where('failed_attempts', '<', self::MAX_ATTEMPTS);
                $stored = $challenge->first();

                if ($stored === null) {
                    return null;
                }

                if (! hash_equals($stored->code_hash, $this->otpHash($stored->id, $input['otp']))) {
                    $challenge->increment('failed_attempts');

                    return null;
                }

                $bySms = $stored->channel === 'sms';
                if ($bySms && $input['phone_normalized'] !== ResidentPhone::normalize($invitation->phone)) {
                    throw ValidationException::withMessages(['phone' => 'Usa el teléfono que recibió el código.']);
                }

                $user = new User();
                $user->forceFill([
                    'name' => $input['name'],
                    'email' => $invitation->email,
                    'cedula' => $input['cedula'],
                    'phone' => $input['phone'],
                    'phone_normalized' => $input['phone_normalized'],
                    'password' => Hash::make($input['password']),
                    'email_verified_at' => $bySms ? null : now(),
                    'phone_verified_at' => $bySms ? now() : null,
                ])->save();

                $now = now();
                DB::table('villa_ownerships')->insert(['villa_id' => $invitation->villa_id, 'user_id' => $user->id, 'started_at' => $now]);
                DB::table('user_legal_acceptances')->insert([
                    'user_id' => $user->id,
                    'terms_version' => $input['terms_version'],
                    'privacy_version' => $input['privacy_version'],
                    'accepted_at' => $now,
                ]);

                if (VillaInvitation::query()->whereKey($invitation->id)->whereNull('consumed_at')
                    ->where('expires_at', '>', $now)->update(['consumed_at' => $now]) !== 1) {
                    throw $this->invalidInvitation();
                }

                if ($challenge->where('expires_at', '>', $now)->delete() !== 1) {
                    throw $this->invalidOtp();
                }

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['registration' => 'No se pudo completar el registro. Contacta a la administración.']);
        }

        if ($resident === null) {
            throw $this->invalidOtp();
        }

        return $resident;
    }

    private function pendingInvitation(string $code, bool $lock = false): VillaInvitation
    {
        $hash = hash('sha256', $code);
        $villaId = VillaInvitation::query()->where('code_hash', $hash)->value('villa_id');
        $villa = $villaId === null ? null : Villa::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($villaId);
        $invitation = $villa?->pendingInvitations()->where('code_hash', $hash)->first();

        if ($invitation === null || $villa->activeOwnerships()->exists()) {
            throw $this->invalidInvitation($this->unusableReason($hash));
        }

        return $invitation;
    }

    private function otpHash(string $id, string $otp): string
    {
        return hash_hmac('sha256', 'resident-registration:'.$id.':'.$otp, app('encrypter')->getKey());
    }

    private function unusableReason(string $hash): string
    {
        $invitation = VillaInvitation::query()->where('code_hash', $hash)->first();

        return match (true) {
            $invitation === null => self::UNKNOWN_CODE,
            $invitation->consumed_at === null && now()->gte($invitation->expires_at) => 'Este código venció. Pide a la administración que te envíe uno nuevo.',
            $invitation->consumed_at === null => 'Esta villa ya tiene propietario. Comunícate con la administración.',
            default => 'Este código ya se usó. Si no asociaste esa villa, comunícate con la administración.',
        };
    }

    private function invalidInvitation(?string $message = null): ValidationException
    {
        return ValidationException::withMessages(['code' => $message ?? 'Este código ya se usó. Si no asociaste esa villa, comunícate con la administración.']);
    }

    private function invalidOtp(): ValidationException
    {
        return ValidationException::withMessages(['otp' => 'El código de verificación no es válido o ha caducado.']);
    }
}
