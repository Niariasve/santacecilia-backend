<?php

namespace App\Http\Controllers;

use App\Models\CategoriaReclamo;
use App\Models\Reclamo;
use App\Services\GestionReclamos;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PanelReclamoController extends Controller
{
    private const FILTERS = ['estado', 'categoria_id', 'prioridad', 'desde', 'hasta', 'vencidos'];

    public function __construct(private readonly GestionReclamos $claims)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $filters = array_filter($request->only(self::FILTERS), static fn ($value): bool => $value !== null);

        try {
            $claims = $this->claims->bandeja($request->user(), $filters);
        } catch (ValidationException $exception) {
            return redirect()->route('panel.reclamos.index')->withErrors($exception->errors());
        }

        return view('panel.reclamos.index', [
            'claims' => $claims->load('categoria', 'villa'),
            'categories' => CategoriaReclamo::query()->orderBy('nombre')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Reclamo $reclamo): View
    {
        // Opening a new claim assigns it (RF-TK-06).
        $claim = $this->claims->abrir($request->user(), $reclamo)->load('categoria', 'villa', 'fotos');
        $link = static fn (string $path): string => Storage::disk(Reclamo::DISK)->temporaryUrl($path, now()->addMinutes(5));

        return view('panel.reclamos.show', [
            'claim' => $claim,
            'photos' => $claim->fotos->map(fn ($photo): string => $link($photo->ruta)),
            'events' => DB::table('eventos_reclamo')->where('reclamo_id', $claim->id)->orderBy('id')->get(),
        ]);
    }

    public function priority(Request $request, Reclamo $reclamo): RedirectResponse
    {
        $priority = $request->input('prioridad');
        $this->claims->priorizar($request->user(), $reclamo, is_string($priority) ? $priority : '');

        return redirect()->route('panel.reclamos.show', $reclamo)->with('status', 'Prioridad guardada.');
    }
}
