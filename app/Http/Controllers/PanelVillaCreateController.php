<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PanelVillaCreateController extends Controller
{
    public function create(): View
    {
        return view('panel.villas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $identity = $request->validate([
            'stage' => ['required', 'string'],
            'block' => ['required', 'string'],
            'number' => ['required', 'string'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
        ], [
            'stage' => 'etapa',
            'block' => 'manzana',
            'number' => 'número',
        ]);

        try {
            $villa = Villa::query()->create($identity);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('panel.villas.create')
                ->withInput($identity)
                ->withErrors(['number' => 'Ya existe una villa con esa etapa, manzana y número.']);
        }

        return redirect()->route('panel.villas.show', $villa)
            ->with('status', 'Villa creada correctamente.');
    }
}
