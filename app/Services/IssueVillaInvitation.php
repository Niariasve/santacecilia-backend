<?php

namespace App\Services;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueVillaInvitation
{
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

            $code = strtoupper(bin2hex(random_bytes(12)));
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
}
