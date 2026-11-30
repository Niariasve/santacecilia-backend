<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use App\Notifications\VillaInvitationCode;
use App\Services\IssueVillaInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PanelVillaInvitationController extends Controller
{
    public function create(string $villaId): View
    {
        $villa = Villa::query()->withRegistrationStatus()->findOrFail($this->parseId($villaId));

        return view('panel.villas.invitation-create', ['villa' => $villa]);
    }

    public function store(Request $request, string $villaId, IssueVillaInvitation $issue): Response|RedirectResponse
    {
        $id = $this->parseId($villaId);
        $validator = Validator::make($request->all() + ['delivery' => 'physical'], [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255'],
            'delivery' => ['required', 'in:physical,email'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'email' => 'Ingresa un correo electrónico válido.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'delivery.in' => 'Selecciona un medio de entrega válido.',
        ], ['name' => 'nombre', 'phone' => 'teléfono', 'email' => 'correo electrónico', 'delivery' => 'medio de entrega']);

        if ($validator->fails()) {
            return redirect()->route('panel.villas.invitations.create', $id)->withErrors($validator);
        }

        try {
            $input = $validator->validated();
            $invitation = $issue->issue($id, $request->user('web'), $input);
        } catch (ValidationException $exception) {
            return redirect()->route('panel.villas.invitations.create', $id)->withErrors($exception->errors());
        }

        if ($input['delivery'] === 'email') {
            return $this->deliver($id, $input['email'], $invitation['code'], $invitation['expires_at'], 'Invitación enviada por correo electrónico.');
        }

        return response()->view('panel.villas.invitation-issued', ['villaId' => $id, 'code' => $invitation['code']], 201)
            ->header('Cache-Control', 'no-store, private');
    }

    public function resend(string $villaId): RedirectResponse
    {
        $id = $this->parseId($villaId);
        // Resolve the current invitation under the same villa lock as issuance.
        $invitation = DB::transaction(function () use ($id) {
            $villa = Villa::query()->lockForUpdate()->findOrFail($id);

            return $villa->activeOwnerships()->exists() ? null : $villa->pendingInvitations()->first();
        }, 3);

        if ($invitation === null) {
            return redirect()->route('panel.villas.show', $id)->withErrors(['delivery' => 'No hay una invitación vigente que se pueda reenviar.']);
        }

        return $this->deliver($id, $invitation->email, Crypt::decryptString($invitation->encrypted_code), $invitation->expires_at, 'Invitación reenviada por correo electrónico.');
    }

    private function deliver(int $id, string $email, string $code, string $expiresAt, string $status): RedirectResponse
    {
        $redirect = redirect()->route('panel.villas.show', $id);

        try {
            Notification::route('mail', $email)->notifyNow(new VillaInvitationCode($code, $expiresAt));
        } catch (TransportExceptionInterface) {
            return $redirect->withErrors(['delivery' => 'No se pudo confirmar el envío. La invitación sigue vigente y puedes reintentar.']);
        }

        return $redirect->with('status', $status);
    }

    private function parseId(string $villaId): int
    {
        $id = filter_var($villaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $id;
    }
}
