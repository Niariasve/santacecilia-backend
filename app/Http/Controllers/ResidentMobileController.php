<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LimitsInvitationCodeAttempts;
use App\Policies\ResidentAccess;
use App\Services\RedeemVillaInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ResidentMobileController extends Controller
{
    use LimitsInvitationCodeAttempts;

    public function me(Request $request): JsonResponse
    {
        return $this->reply($request->user()->only(['id', 'name', 'email', 'phone']));
    }

    public function villas(Request $request, ResidentAccess $access): JsonResponse
    {
        return $this->reply($access->villas($request->user())->orderBy('id')->get(['id', 'stage', 'block', 'number'])->all());
    }

    public function associateVilla(Request $request, RedeemVillaInvitation $redemption): JsonResponse
    {
        $input = $request->validate(
            ['code' => ['required', 'string', 'regex:/\A[A-Z0-9]{6}\z/']],
            ['code.*' => RedeemVillaInvitation::UNKNOWN_CODE],
        );
        $villa = $this->guardingCode($request, fn () => $redemption->associate($input['code'], $request->user()));

        return $this->reply($villa->only(['id', 'stage', 'block', 'number']), 201);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status)->header('Cache-Control', 'no-store, private');
    }
}
