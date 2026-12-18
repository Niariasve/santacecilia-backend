<?php

namespace App\Http\Controllers;

use App\Services\Notificaciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Notification center of the resident (HU-NT-03; RF-NT-04). */
class ResidentNotificacionController extends Controller
{
    public function __construct(private readonly Notificaciones $notificaciones)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(
            [
                'categoria' => ['sometimes', 'string', Rule::in(Notificaciones::CATEGORIAS)],
                'solo_no_leidas' => ['sometimes', 'boolean'],
                'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            ],
            [
                'categoria.*' => 'Elige reclamos, pagos, facturas o publicaciones.',
                'solo_no_leidas.*' => 'Indica si quieres ver solo las no leídas.',
                'page.*' => 'Esa página no existe. Vuelve al inicio de tus notificaciones.',
            ],
        );
        $userId = $request->user()->id;
        $page = DB::table('notificaciones')->where('user_id', $userId)
            ->when($input['categoria'] ?? null, fn ($query, $categoria) => $query->where('categoria', $categoria))
            ->when($request->boolean('solo_no_leidas'), fn ($query) => $query->whereNull('leida_en'))
            ->orderByDesc('creado_en')->orderByDesc('id')
            ->paginate(20);
        $villas = DB::table('villas')->whereIn('id', $page->pluck('villa_id')->filter()->unique())->get()->keyBy('id');

        return $this->reply([
            'data' => $page->getCollection()->map(fn (object $fila): array => $this->item($fila, $villas[$fila->villa_id] ?? null))->all(),
            'meta' => [
                'pagina' => $page->currentPage(), 'ultima_pagina' => $page->lastPage(), 'total' => $page->total(),
                'no_leidas' => $this->notificaciones->noLeidas($userId),
            ],
        ]);
    }

    public function read(Request $request, int $notificacion): JsonResponse
    {
        abort_unless($this->notificaciones->marcarLeida($request->user()->id, $notificacion), 404, 'Esa notificación ya no está disponible.');
        $fila = DB::table('notificaciones')->where('id', $notificacion)->first();
        $villa = $fila->villa_id === null ? null : DB::table('villas')->find($fila->villa_id);

        return $this->reply(['data' => $this->item($fila, $villa)]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $this->notificaciones->marcarTodasLeidas($request->user()->id);

        return $this->reply(['data' => ['no_leidas' => 0]]);
    }

    private function item(object $fila, ?object $villa): array
    {
        return [
            'id' => $fila->id,
            'categoria' => $fila->categoria,
            'titulo' => $fila->titulo,
            'mensaje' => $fila->mensaje,
            'villa' => $villa === null ? null : ['id' => $villa->id, 'stage' => $villa->stage, 'block' => $villa->block, 'number' => $villa->number],
            'destino' => $fila->objeto_tipo === null ? null : ['tipo' => $fila->objeto_tipo, 'id' => $fila->objeto_id],
            'creado_en' => Carbon::parse($fila->creado_en)->toIso8601String(),
            'leida' => $fila->leida_en !== null,
        ];
    }

    private function reply(array $body): JsonResponse
    {
        return response()->json($body)->header('Cache-Control', 'no-store, private');
    }
}
