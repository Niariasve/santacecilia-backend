<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureResidentMobileAccess;
use App\Services\RedeemVillaInvitation;
use App\Services\ResidentCedula;
use App\Services\ResidentPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResidentRegistrationController extends Controller
{
    // A 6-character code is guessable, so unknown codes are capped per address and overall.
    private const UNKNOWN_CODES_PER_ADDRESS_HOURLY = 20;

    private const UNKNOWN_CODES_OVERALL_DAILY = 1000;

    public function __construct(private readonly RedeemVillaInvitation $redemption)
    {
    }

    public function validateInvitation(Request $request): JsonResponse
    {
        $input = $this->validated($request);
        $invitation = $this->guardingCode($request, fn () => $this->redemption->validateCode($input['code']));

        return $this->reply([...$this->legalDocuments(), 'invitation' => $invitation]);
    }

    public function challenge(Request $request): JsonResponse
    {
        $input = $this->validated($request, ['channel' => ['sometimes', 'string', Rule::in(['email', 'sms'])]]);
        $this->legalDocuments();

        $id = $this->guardingCode($request, fn () => $this->redemption->startChallenge($input['code'], $input['channel'] ?? 'email'));

        return $this->reply(['challenge_id' => $id], 201);
    }

    public function complete(Request $request): JsonResponse
    {
        $documents = $this->legalDocuments();
        $input = $this->validated($request, [
            'challenge_id' => ['required', 'uuid'],
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'name' => ['required', 'string', 'max:255'],
            'cedula' => ['bail', 'required', 'string',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (! ResidentCedula::isValid($value)) {
                        $fail('Revisa tu número de cédula.');
                    }
                },
            ],
            'phone' => ['required', 'string', 'max:64'],
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/[\p{L}]/u', 'regex:/[0-9]/',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('La contraseña no es válida o es demasiado larga.');
                    }
                },
            ],
            'device_name' => ['sometimes', 'string', 'max:100'],
            'accept_terms' => ['accepted'],
            'accept_privacy' => ['accepted'],
            'terms_version' => ['required', 'string', Rule::in([$documents['terms']['version']])],
            'privacy_version' => ['required', 'string', Rule::in([$documents['privacy']['version']])],
        ]);

        $input['phone_normalized'] = ResidentPhone::normalize($input['phone']);
        if ($input['phone_normalized'] === null) {
            throw ValidationException::withMessages(['phone' => 'Ingresa un teléfono válido.']);
        }

        $resident = $this->guardingCode($request, fn () => $this->redemption->complete($input));
        $session = isset($input['device_name']) ? [
            'token' => $resident->createToken($input['device_name'], [EnsureResidentMobileAccess::ABILITY])->plainTextToken,
            'token_type' => 'Bearer',
        ] : [];

        return $this->reply(['message' => '¡Tu cuenta está lista!', ...$session], 201);
    }

    private function guardingCode(Request $request, \Closure $action): mixed
    {
        $limits = [
            'invitation-code:ip:'.$request->ip() => [self::UNKNOWN_CODES_PER_ADDRESS_HOURLY, 3600],
            'invitation-code:all' => [self::UNKNOWN_CODES_OVERALL_DAILY, 86400],
        ];

        foreach ($limits as $key => [$max]) {
            abort_if(RateLimiter::tooManyAttempts($key, $max), 429, 'Demasiados intentos. Vuelve a intentarlo más tarde.');
        }

        try {
            return $action();
        } catch (ValidationException $exception) {
            if (array_key_exists('code', $exception->errors())) {
                foreach ($limits as $key => [, $seconds]) {
                    RateLimiter::hit($key, $seconds);
                }
            }

            throw $exception;
        }
    }

    private function validated(Request $request, array $rules = []): array
    {
        return $request->validate(['code' => ['required', 'string', 'regex:/\A[A-Z0-9]{6}\z/'], ...$rules], [
            'channel.*' => 'Elige recibir el código por correo o por SMS.',
            'code.*' => 'El código de invitación no es válido o ya no está disponible.',
            'otp.*' => 'El código de verificación no es válido o ha caducado.',
            'challenge_id.*' => 'La verificación no es válida.',
            'terms_version.*' => 'Revisa la versión vigente de los términos de uso.',
            'privacy_version.*' => 'Revisa la versión vigente de la política de privacidad.',
            'accept_terms.accepted' => 'Debes aceptar los términos de uso.',
            'accept_privacy.accepted' => 'Debes aceptar la política de privacidad.',
            'password.regex' => 'La contraseña debe incluir una letra y un número.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
        ], ['name' => 'nombre', 'cedula' => 'cédula', 'phone' => 'teléfono', 'password' => 'contraseña']);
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
