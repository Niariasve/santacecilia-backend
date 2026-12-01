<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ResidentPasswordResetCode;
use App\Policies\ResidentAccess;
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
    public function challenge(Request $request, ResidentAccess $access): JsonResponse
    {
        $input = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $id = (string) Str::uuid();
        $delivery = DB::transaction(function () use ($input, $id, $access): ?array {
            $matches = User::query()->whereRaw('LOWER(email) = ?', [strtolower($input['email'])])
                ->limit(2)->lockForUpdate()->get();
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

            return [$user->email, $code];
        });

        if ($delivery !== null) {
            try {
                Notification::route('mail', $delivery[0])->notify(new ResidentPasswordResetCode($delivery[1]));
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
