<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureResidentMobileAccess;
use App\Models\User;
use App\Policies\ResidentAccess;
use App\Services\ResidentPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResidentLoginController extends Controller
{
    public function __invoke(Request $request, ResidentAccess $access): JsonResponse
    {
        $input = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        return DB::transaction(function () use ($input, $access): JsonResponse {
            $identifier = $input['identifier'];
            $phone = ResidentPhone::normalize($identifier);
            $query = User::query();
            $matches = ($phone === null
                ? $query->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
                : $query->where('phone_normalized', $phone)->whereNull('deactivated_at'))
                ->limit(2)->lockForUpdate()->get();
            if ($phone !== null && $matches->isEmpty()) {
                $matches = User::query()->where('phone_normalized', $phone)->whereNotNull('deactivated_at')
                    ->limit(2)->lockForUpdate()->get();
            }
            $user = $matches->count() === 1 ? $matches->first() : null;

            if (! $user || strlen($input['password']) > 72 || ! Hash::check($input['password'], $user->password)) {
                return $this->reply(['code' => 'invalid_credentials', 'message' => 'Correo o contraseña incorrectos'], 401);
            }

            if ($user->deactivated_at !== null) {
                return $this->reply(['code' => 'account_disabled', 'message' => 'La cuenta está desactivada. Contacta a la administración.'], 403);
            }

            if (! $access->allows($user)) {
                return $this->reply(['code' => 'resident_access_denied'], 403);
            }

            return $this->reply([
                'token' => $user->createToken($input['device_name'], [EnsureResidentMobileAccess::ABILITY])->plainTextToken,
                'token_type' => 'Bearer',
            ]);
        });
    }

    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private');
    }
}
