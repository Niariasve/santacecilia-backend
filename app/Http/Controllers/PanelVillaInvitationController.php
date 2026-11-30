<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use App\Services\IssueVillaInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'email' => 'Ingresa un correo electrónico válido.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
        ], ['name' => 'nombre', 'phone' => 'teléfono', 'email' => 'correo electrónico']);

        if ($validator->fails()) {
            return redirect()->route('panel.villas.invitations.create', $id)->withErrors($validator);
        }

        try {
            $code = $issue->issue($id, $request->user('web'), $validator->validated());
        } catch (ValidationException $exception) {
            return redirect()->route('panel.villas.invitations.create', $id)->withErrors($exception->errors());
        }

        return response()->view('panel.villas.invitation-issued', ['villaId' => $id, 'code' => $code], 201)
            ->header('Cache-Control', 'no-store, private');
    }

    private function parseId(string $villaId): int
    {
        $id = filter_var($villaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $id;
    }
}
