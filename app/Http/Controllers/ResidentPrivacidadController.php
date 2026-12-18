<?php

namespace App\Http\Controllers;

use App\Notifications\SolicitudDatosPersonales;
use App\Services\ExportarDatosPersonales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Personal data rights of the resident (HU-AU-04; RF-AU-03, RF-AU-04). */
class ResidentPrivacidadController extends Controller
{
    private const UNAVAILABLE = 'No pudimos enviar tu solicitud. Inténtalo más tarde o escribe a la administración.';

    public function request(Request $request): JsonResponse
    {
        $input = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(SolicitudDatosPersonales::TIPOS))],
            'detail' => [Rule::requiredIf($request->input('type') !== 'acceso'), 'nullable', 'string', 'max:1000'],
        ], [
            'type.*' => 'Elige qué quieres pedir: acceso, rectificación, eliminación u oposición.',
            'detail.required' => 'Cuéntanos qué dato quieres corregir, eliminar o por qué te opones.',
            'detail.*' => 'Escribe el detalle en menos de 1000 caracteres.',
        ]);
        $destination = config('privacidad.correo_solicitudes');
        $user = $request->user();
        $unavailable = response()->json(['message' => self::UNAVAILABLE], 503)->header('Cache-Control', 'no-store, private');

        if (! is_string($destination) || filter_var($destination, FILTER_VALIDATE_EMAIL) === false) {
            return $unavailable;
        }

        try {
            Notification::route('mail', $destination)->notifyNow(new SolicitudDatosPersonales(
                $input['type'],
                $input['detail'] ?? null,
                $user->name,
                $user->email,
                $user->phone,
                $user->cedula,
            ));
        } catch (TransportExceptionInterface) {
            return $unavailable;
        }

        return response()->json(['message' => 'Enviamos tu solicitud a la administración. Te responderemos por correo.'], 202)
            ->header('Cache-Control', 'no-store, private');
    }

    public function export(Request $request, ExportarDatosPersonales $export): JsonResponse
    {
        return response()->json(['data' => $export->para($request->user())], 200, [], JSON_UNESCAPED_UNICODE)
            ->header('Content-Disposition', 'attachment; filename="mis-datos-santa-cecilia.json"')
            ->header('Cache-Control', 'no-store, private');
    }
}
