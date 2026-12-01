<?php

namespace App\Http\Controllers;

use App\Services\RedeemVillaInvitation;
use App\Services\ResidentPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResidentRegistrationController extends Controller
{
    public function __construct(private readonly RedeemVillaInvitation $redemption)
    {
    }

    public function validateInvitation(Request $request): JsonResponse
    {
        $input = $this->validated($request);
        $this->redemption->validateCode($input['code']);

        return $this->reply($this->legalDocuments());
    }

    public function challenge(Request $request): JsonResponse
    {
        $input = $this->validated($request);
        $this->legalDocuments();

        return $this->reply(['challenge_id' => $this->redemption->startChallenge($input['code'])], 201);
    }

    public function complete(Request $request): JsonResponse
    {
        $documents = $this->legalDocuments();
        $input = $this->validated($request, [
            'challenge_id' => ['required', 'uuid'],
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:64'],
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/[\p{L}]/u', 'regex:/[0-9]/',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('La contraseña no es válida o es demasiado larga.');
                    }
                },
            ],
            'accept_terms' => ['accepted'],
            'accept_privacy' => ['accepted'],
            'terms_version' => ['required', 'string', Rule::in([$documents['terms']['version']])],
            'privacy_version' => ['required', 'string', Rule::in([$documents['privacy']['version']])],
        ]);

        $input['phone_normalized'] = ResidentPhone::normalize($input['phone']);
        if ($input['phone_normalized'] === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Ingresa un teléfono válido.']);
        }

        $this->redemption->complete($input);

        return $this->reply(['message' => '¡Tu cuenta está lista!'], 201);
    }

    private function validated(Request $request, array $rules = []): array
    {
        return $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9A-F]{24}\z/'], ...$rules], [
            'code.*' => 'El código de invitación no es válido o ya no está disponible.',
            'otp.*' => 'El código de verificación no es válido o ha caducado.',
            'challenge_id.*' => 'La verificación por correo no es válida.',
            'terms_version.*' => 'Revisa la versión vigente de los términos de uso.',
            'privacy_version.*' => 'Revisa la versión vigente de la política de privacidad.',
            'accept_terms.accepted' => 'Debes aceptar los términos de uso.',
            'accept_privacy.accepted' => 'Debes aceptar la política de privacidad.',
            'password.regex' => 'La contraseña debe incluir una letra y un número.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
        ], ['name' => 'nombre', 'phone' => 'teléfono', 'password' => 'contraseña']);
    }

    private function legalDocuments(): array
    {
        $documents = config('resident_registration');

        foreach (['terms', 'privacy'] as $key) {
            $version = $documents[$key]['version'] ?? null;
            $url = $documents[$key]['url'] ?? null;

            abort_unless(
                is_string($version) && trim($version) !== '' && strlen($version) <= 255
                && is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL),
                503,
                'El registro no está disponible en este momento.'
            );
        }

        return $documents;
    }

    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private');
    }
}
