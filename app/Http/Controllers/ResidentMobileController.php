<?php

namespace App\Http\Controllers;

use App\Policies\ResidentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ResidentMobileController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return $this->reply($request->user()->only(['id', 'name', 'email', 'phone']));
    }

    public function villas(Request $request, ResidentAccess $access): JsonResponse
    {
        return $this->reply($access->villas($request->user())->orderBy('id')->get(['id', 'stage', 'block', 'number'])->all());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function reply(array $data): JsonResponse
    {
        return response()->json(['data' => $data])->header('Cache-Control', 'no-store, private');
    }
}
