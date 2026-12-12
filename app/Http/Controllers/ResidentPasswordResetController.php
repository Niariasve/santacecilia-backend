<?php

namespace App\Http\Controllers;

use App\Jobs\SendSms;
use App\Models\User;
use App\Notifications\ResidentPasswordResetCode;
use App\Policies\ResidentAccess;
use App\Services\ResidentPhone;
use App\Services\Sms\SmsSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResidentPasswordResetController extends Controller
{
    public function challenge(Request $request, ResidentAccess $access, SmsSender $sms): JsonResponse
    {
        $input = $request->validate([
            'email' => ['required_without:phone', 'prohibits:phone', 'email', 'max:255'],
            'phone' => ['string', 'max:64'],
        ]);
        $bySms = isset($input['phone']);
        // Checked before any lookup so the answer does not depend on the account.
        abort_if($bySms && ! $sms->available(), 503, 'El envío de SMS no está disponible.');
        $id = (string) Str::uuid();
        $delivery = DB::transaction(function () use ($input, $id, $access, $bySms): ?array {
            $phone = $bySms ? ResidentPhone::normalize($input['phone']) : null;
            if ($bySms && ($phone === null || ! ResidentPhone::isEcuadorianMobile($phone))) {
                return null;
            }

            $query = $bySms
                ? User::query()->where('phone_normalized', $phone)->whereNotNull('phone_verified_at')->whereNull('deactivated_at')
                : User::query()->whereRaw('LOWER(email) = ?', [strtolower($input['email'])])->whereNotNull('email_verified_at');
            $matches = $query->limit(2)->lockForUpdate()->get();
            $user = $matches->count() === 1 ? $matches->first() : null;
            if (! $user || ! $access->allows($user)) {
                return null;
            }

            $challenges = DB::table('resident_password_reset_challenges')->where('user_id', $user->id);
            if ($challenges->where('created_at', '>', now()->subMinute())->exists()) {
                return null;
            }

            $code = sprintf('%06d', random_int(0, 999999));
            DB::table('resident_password_reset_challenges')->updateOrInsert(['user_id' => $user->id], [
                'id' => $id, 'code_hash' => $this->digest($id, $code), 'created_at' => now(),
                'expires_at' => now()->addMinutes(5), 'failed_attempts' => 0,
            ]);

            return [$bySms ? $user->phone_normalized : $user->email, $code];
        });

        if ($delivery !== null) {
            try {
                if ($bySms) {
                    SendSms::dispatch($delivery[0], "Santa Cecilia: tu código es {$delivery[1]}. Caduca en 5 minutos.", now()->addMinutes(5)->getTimestamp());
                } else {
                    Notification::route('mail', $delivery[0])->notify(new ResidentPasswordResetCode($delivery[1]));
                }
            } catch (\Exception) {
                Log::error('Resident password recovery notification could not be queued.');
            }
        }

        return response()->json(['challenge_id' => $id], 202)->header('Cache-Control', 'no-store, private');
    }

    public function reset(Request $request, ResidentAccess $access): Response
    {
        $input = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[\p{L}]/u', 'regex:/[0-9]/',
                static function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('La contraseña no es válida o es demasiado larga.');
                    }
                },
            ],
        ]);

        $changed = DB::transaction(function () use ($input, $access): bool {
            $id = $input['challenge_id'];
            $challenges = DB::table('resident_password_reset_challenges')->where('id', $id);
            $userId = $challenges->value('user_id');
            $user = $userId === null ? null : User::query()->lockForUpdate()->find($userId);
            if (! $user || ! $access->allows($user)) {
                return false;
            }

            $challenge = $challenges->where('expires_at', '>', now())->where('failed_attempts', '<', 5)->first();
            if (! $challenge) {
                return false;
            }
            if (! hash_equals($challenge->code_hash, $this->digest($id, $input['otp']))) {
                $challenges->increment('failed_attempts');

                return false;
            }
            if ($challenges->delete() !== 1) {
                return false;
            }

            $user->forceFill(['password' => $input['password']])->save();

            return true;
        });
        if (! $changed) {
            throw ValidationException::withMessages(['otp' => 'El código de recuperación no es válido o ha caducado.']);
        }

        return response()->noContent();
    }

    private function digest(string $id, string $code): string
    {
        return hash_hmac('sha256', 'resident-password-reset:'.$id.':'.$code, app('encrypter')->getKey());
    }
}
