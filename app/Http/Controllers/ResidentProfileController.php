<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ChangeResidentContact;
use App\Services\ResidentPhone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResidentProfileController extends Controller
{
    /** Photos are private: always this disk, never the configurable default. */
    private const PHOTO_DISK = 'local';

    private const PHOTO_LINK_MINUTES = 5;

    public function show(Request $request): JsonResponse
    {
        return $this->profile($request->user());
    }

    public function update(Request $request, ChangeResidentContact $contacts): JsonResponse
    {
        $input = $request->validate([
            'email' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:64'],
            'emergency_contact' => ['sometimes', 'nullable', 'array'],
            'emergency_contact.name' => [Rule::requiredIf(is_array($request->input('emergency_contact'))), 'string', 'max:255'],
            'emergency_contact.phone' => [Rule::requiredIf(is_array($request->input('emergency_contact'))), 'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $phone = is_string($value) ? ResidentPhone::normalize($value) : null;
                    if ($phone === null || ! ResidentPhone::isEcuadorianMobile($phone)) {
                        $fail('Escribe un celular ecuatoriano de 10 números, por ejemplo 098 765 4321.');
                    }
                },
            ],
            'emergency_contact.relationship' => ['nullable', 'string', 'max:60'],
        ], [
            'emergency_contact.array' => 'Revisa los datos de tu contacto de emergencia.',
            'emergency_contact.name.*' => 'Escribe el nombre de tu contacto.',
            'emergency_contact.relationship.*' => 'Escribe el parentesco en menos de 60 caracteres.',
            'emergency_contact.name.required' => 'Escribe el nombre de tu contacto.',
            'emergency_contact.phone.required' => 'Escribe el celular de tu contacto.',
            'email.*' => 'Revisa tu correo, por ejemplo nombre@correo.com.',
            'phone.*' => 'Escribe un celular ecuatoriano de 10 números, por ejemplo 098 765 4321.',
        ]);

        try {
            $user = DB::transaction(function () use ($request, $input, $contacts): User {
                $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                $contacts->apply($user, $input);

                if (array_key_exists('emergency_contact', $input)) {
                    $contact = $input['emergency_contact'];
                    $user->forceFill([
                        'emergency_contact_name' => $contact['name'] ?? null,
                        'emergency_contact_phone' => isset($contact['phone']) ? ResidentPhone::normalize($contact['phone']) : null,
                        'emergency_contact_relationship' => $contact['relationship'] ?? null,
                    ]);
                }
                $user->save();

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['profile' => 'Ese correo o celular ya está registrado en otra cuenta. Usa otro.']);
        }

        return $this->profile($user);
    }

    public function requestContactChange(Request $request, ChangeResidentContact $contacts): JsonResponse
    {
        $input = $request->validate([
            'channel' => ['required', 'string', Rule::in(['email', 'sms'])],
            'value' => ['required', 'string', 'max:255'],
            'current_password' => ['required', 'string', 'max:72'],
        ], [
            'channel.*' => 'Elige verificar el correo o el celular.',
            'value.*' => 'Escribe el correo o celular nuevo.',
            'current_password.*' => 'Escribe tu contraseña actual.',
        ]);
        $this->confirmPassword($request->user(), $input['current_password']);
        $id = $contacts->startChallenge($request->user(), $input['channel'], $input['value']);

        return response()->json(['challenge_id' => $id], 201)->header('Cache-Control', 'no-store, private');
    }

    public function verifyContactChange(Request $request, ChangeResidentContact $contacts, string $challenge): Response
    {
        $input = $request->validate(
            ['otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']],
            ['otp.*' => 'Escribe el código de 6 números que te enviamos.'],
        );
        $contacts->verify($request->user(), $challenge, $input['otp']);

        return response()->noContent();
    }

    public function storePhoto(Request $request): JsonResponse
    {
        $request->validate(
            ['photo' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png', 'max:5120']],
            [
                'photo.required' => 'Elige una foto.',
                'photo.mimes' => 'La foto debe ser JPG o PNG. Elige otra.',
                'photo.max' => 'La foto pesa más de 5 MB. Elige una más liviana.',
                'photo.*' => 'No pudimos recibir la foto. Elige una JPG o PNG de hasta 5 MB.',
            ],
        );
        $path = $request->file('photo')->store('profile-photos', self::PHOTO_DISK);
        abort_if($path === false, 503, 'No pudimos guardar la foto. Inténtalo de nuevo.');

        try {
            return $this->replacePhoto($request->user(), $path);
        } catch (\Throwable $exception) {
            // Keep no orphan file when the record could not be updated.
            if ($request->user()->fresh()?->profile_photo_path !== $path) {
                Storage::disk(self::PHOTO_DISK)->delete($path);
            }

            throw $exception;
        }
    }

    public function destroyPhoto(Request $request): JsonResponse
    {
        return $this->replacePhoto($request->user(), null);
    }

    /** A stolen device token must not be enough to take over the account. */
    private function confirmPassword(User $user, string $password): void
    {
        $key = 'contact-change-password:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Demasiados intentos con la contraseña. Espera 15 minutos.');

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 900);

            throw ValidationException::withMessages([
                'current_password' => 'La contraseña no es correcta. Escríbela de nuevo o recupérala desde el inicio de sesión.',
            ]);
        }
        RateLimiter::clear($key);
    }

    private function replacePhoto(User $user, ?string $path): JsonResponse
    {
        $previous = DB::transaction(function () use ($user, $path): ?string {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            $previous = $current->profile_photo_path;
            $current->forceFill(['profile_photo_path' => $path])->save();

            return $previous;
        }, 3);

        if ($previous !== null) {
            Storage::disk(self::PHOTO_DISK)->delete($previous);
        }

        return $this->profile($user->refresh());
    }

    private function profile(User $user): JsonResponse
    {
        $acceptance = DB::table('user_legal_acceptances')->where('user_id', $user->id)->orderByDesc('accepted_at')->orderByDesc('id')->first();

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'photo_url' => $user->profile_photo_path === null ? null : Storage::disk(self::PHOTO_DISK)
                ->temporaryUrl($user->profile_photo_path, now()->addMinutes(self::PHOTO_LINK_MINUTES)),
            'emergency_contact' => $user->emergency_contact_name === null ? null : [
                'name' => $user->emergency_contact_name,
                'phone' => $user->emergency_contact_phone,
                'relationship' => $user->emergency_contact_relationship,
            ],
            'privacy' => $acceptance === null ? null : [
                'version' => $acceptance->privacy_version,
                'accepted_at' => Carbon::parse($acceptance->accepted_at)->toIso8601String(),
            ],
        ]])->header('Cache-Control', 'no-store, private');
    }
}
