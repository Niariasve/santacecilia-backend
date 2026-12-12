<?php

namespace App\Services;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueVillaInvitation
{
    // No 0/O or 1/I: the code is often copied by hand.
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @return array{code: string, expires_at: string} */
    public function issue(int $villaId, User $issuer, array $contact): array
    {
        return DB::transaction(function () use ($villaId, $issuer, $contact): array {
            $villa = Villa::query()->lockForUpdate()->findOrFail($villaId);

            if ($villa->activeOwnerships()->exists()) {
                throw ValidationException::withMessages(['villa' => 'Ya tiene propietario.']);
            }

            if ($villa->pendingInvitations()->exists()) {
                throw ValidationException::withMessages(['villa' => 'La villa ya tiene una invitación vigente.']);
            }

            $code = $this->unusedCode();
            $now = now();
            $expiresAt = $now->copy()->addDays(7)->toDateTimeString();
            DB::table('villa_invitations')->insert([
                'villa_id' => $villa->id,
                'created_by' => $issuer->id,
                'name' => $contact['name'],
                'phone' => $contact['phone'],
                'email' => $contact['email'],
                'encrypted_code' => Crypt::encryptString($code),
                'code_hash' => hash('sha256', $code),
                'created_at' => $now,
                'expires_at' => $expiresAt,
            ]);

            return ['code' => $code, 'expires_at' => $expiresAt];
        }, 3);
    }

    private function unusedCode(): string
    {
        do {
            $code = '';
            for ($position = 0; $position < 6; $position++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (DB::table('villa_invitations')->where('code_hash', hash('sha256', $code))->exists());

        return $code;
    }
}
