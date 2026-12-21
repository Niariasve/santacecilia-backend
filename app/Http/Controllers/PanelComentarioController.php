<?php

namespace App\Http\Controllers;

use App\Models\Comentario;
use App\Services\GestionPublicaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Moderation of residents' comments (HU-FN-07). */
class PanelComentarioController extends Controller
{
    public function __construct(private readonly GestionPublicaciones $publications)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $filter = $request->query('filtro', 'reportados');

        try {
            $comments = $this->publications->comentarios($request->user(), is_string($filter) ? $filter : '');
        } catch (ValidationException $exception) {
            return redirect()->route('panel.comentarios.index')->withErrors($exception->errors());
        }

        return view('panel.comentarios.index', ['comments' => $comments, 'filter' => $filter]);
    }

    public function hide(Request $request, Comentario $comentario): RedirectResponse
    {
        $this->publications->ocultar($request->user(), $comentario);

        return back(fallback: route('panel.comentarios.index'))->with('status', 'Comentario oculto. Los residentes ya no lo ven.');
    }
}
