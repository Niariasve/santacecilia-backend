<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ContactChangeCode;
use App\Services\Sms\SmsDeliveryException;
use App\Services\Sms\SmsLimitException;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** A new email or phone is a login identifier, so it is saved only after a code proves it. */
class ChangeResidentContact
{
    private const MAX_ATTEMPTS = 5;

    private const VERIFIED_FOR_MINUTES = 30;

    public function __construct(private readonly SmsSender $sms)
    {
    }

    public function startChallenge(User $user, string $channel, string $value): string
    {
        $destination = $this->destination($channel, $value);
        abort_if($channel === 'sms' && ! $this->sms->available(), 503, 'No podemos enviar SMS ahora. Inténtalo más tarde.');
        $this->assertFree($user, $channel, $destination, 'value');

        $id = (string) Str::uuid();
        $code = sprintf('%06d', random_int(0, 999999));

        DB::transaction(function () use ($user, $channel, $destination, $id, $code): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $now = now();
            $existing = DB::table('contact_change_challenges')->where('user_id', $user->id)->where('channel', $channel);
            abort_if($existing->clone()->where('created_at', '>', $now->copy()->subMinute())->exists(), 429, 'Espera un minuto antes de pedir otro código.');

            $existing->delete();
            DB::table('contact_change_challenges')->insert([
                'id' => $id, 'user_id' => $user->id, 'channel' => $channel, 'destination' => $destination,
                'code_hash' => $this->hash($id, $code), 'created_at' => $now, 'expires_at' => $now->copy()->addMinutes(5),
            ]);
        }, 3);

        try {
            if ($channel === 'sms') {
                $this->sms->send($destination, "Santa Cecilia: tu código es {$code}. Caduca en 5 minutos.");
            } else {
                Notification::route('mail', $destination)->notifyNow(new ContactChangeCode($code));
            }
        } catch (SmsLimitException) {
            abort(429, 'Se alcanzó el límite diario de SMS. Inténtalo mañana.');
        } catch (TransportExceptionInterface|SmsDeliveryException) {
            abort(503, 'No pudimos enviar el código. Vuelve a intentarlo en un minuto.');
        }

        return $id;
    }

    public function verify(User $user, string $id, string $code): void
    {
        // The error is returned, not thrown, so that the failed attempt is committed.
        $error = DB::transaction(function () use ($user, $id, $code): ?string {
            $challenge = DB::table('contact_change_challenges')->where('id', $id)->where('user_id', $user->id);
            $stored = $challenge->clone()->lockForUpdate()->first();

            if ($stored === null || now()->gte($stored->expires_at)) {
                return 'El código venció. Pide uno nuevo.';
            }
            if ($stored->failed_attempts >= self::MAX_ATTEMPTS) {
                return 'Demasiados intentos con este código. Pide uno nuevo.';
            }
            if (! hash_equals($stored->code_hash, $this->hash($id, $code))) {
                $challenge->increment('failed_attempts');

                return 'El código no es correcto. Revisa el mensaje o pide uno nuevo.';
            }
            $challenge->update(['verified_at' => now()]);

            return null;
        }, 3);

        if ($error !== null) {
            throw ValidationException::withMessages(['otp' => $error]);
        }
    }

    /**
     * Writes the verified email and phone on the user; the caller saves it inside its transaction.
     *
     * @param array{email?: string, phone?: string} $changes
     */
    public function apply(User $user, array $changes): void
    {
        if (isset($changes['email']) && mb_strtolower($changes['email']) !== mb_strtolower($user->email)) {
            $email = $this->destination('email', $changes['email']);
            $this->consume($user, 'email', $email, 'email', 'Verifica tu correo nuevo para guardarlo.');
            $user->forceFill(['email' => $email, 'email_verified_at' => now()]);
        }

        $normalized = isset($changes['phone']) ? ResidentPhone::normalize($changes['phone']) : null;
        if (isset($changes['phone']) && ($normalized === null || $normalized !== $user->phone_normalized)) {
            $phone = $this->destination('sms', $changes['phone'], 'phone');
            $this->consume($user, 'sms', $phone, 'phone', 'Verifica tu celular nuevo para guardarlo.');
            $user->forceFill(['phone' => $changes['phone'], 'phone_normalized' => $phone, 'phone_verified_at' => now()]);
        }

        if ($user->isDirty(['email', 'phone_normalized'])) {
            // A recovery code already sent to the old contact must stop working.
            DB::table('resident_password_reset_challenges')->where('user_id', $user->id)->delete();
        }
    }

    public static function takenMessage(string $channel): string
    {
        return $channel === 'email'
            ? 'Ese correo ya está registrado en otra cuenta. Usa otro.'
            : 'Ese celular ya está registrado en otra cuenta. Usa otro.';
    }

    private function consume(User $user, string $channel, string $destination, string $field, string $message): void
    {
        $this->assertFree($user, $channel, $destination, $field);

        $consumed = DB::table('contact_change_challenges')
            ->where('user_id', $user->id)->where('channel', $channel)->where('destination', $destination)
            ->where('verified_at', '>', now()->subMinutes(self::VERIFIED_FOR_MINUTES))
            ->delete();

        if ($consumed !== 1) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function destination(string $channel, string $value, string $field = 'value'): string
    {
        if ($channel === 'email') {
            $email = mb_strtolower(trim($value));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
                throw ValidationException::withMessages([$field => 'Revisa tu correo, por ejemplo nombre@correo.com.']);
            }

            return $email;
        }

        $phone = ResidentPhone::normalize($value);
        if ($phone === null || ! ResidentPhone::isEcuadorianMobile($phone)) {
            throw ValidationException::withMessages([$field => 'Escribe un celular ecuatoriano de 10 números, por ejemplo 098 765 4321.']);
        }

        return $phone;
    }

    private function assertFree(User $user, string $channel, string $destination, string $field): void
    {
        $others = User::query()->whereKeyNot($user->id);
        $taken = $channel === 'email'
            ? $others->whereRaw('lower(email) = ?', [$destination])->exists()
            : $others->where('phone_normalized', $destination)->whereNull('deactivated_at')->exists();

        if ($taken) {
            throw ValidationException::withMessages([$field => self::takenMessage($channel)]);
        }
    }

    private function hash(string $id, string $code): string
    {
        return hash_hmac('sha256', 'contact-change:'.$id.':'.$code, app('encrypter')->getKey());
    }
}
