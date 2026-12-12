<?php

namespace App\Http\Controllers;

use App\Models\Publicacion;
use App\Services\VistaPublicacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResidentPublicacionController extends Controller
{
    private const UNAVAILABLE = 'Esta publicación ya no está disponible. Vuelve a Noticias.';

    public function __construct(private readonly VistaPublicacion $vista)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(
            ['categoria' => ['sometimes', 'string', Rule::in(Publicacion::CATEGORIAS)]],
            ['categoria.*' => 'Elige una de las categorías de Noticias.'],
        );
        $page = Publicacion::query()->visibles()
            ->when($input['categoria'] ?? null, fn ($query, $categoria) => $query->where('categoria', $categoria))
            ->orderByDesc('fijada')->orderByDesc('publicar_en')->orderByDesc('id')
            ->paginate(20);

        return $this->reply([
            'data' => $this->vista->lista($page->getCollection(), $request->user()),
            'meta' => ['pagina' => $page->currentPage(), 'ultima_pagina' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, int $publicacion): JsonResponse
    {
        return $this->detail($request, $this->visible($publicacion));
    }

    private function visible(int $id): Publicacion
    {
        $publicacion = Publicacion::query()->visibles()->find($id);
        abort_if($publicacion === null, 404, self::UNAVAILABLE);

        return $publicacion;
    }

    private function detail(Request $request, Publicacion $publicacion, int $status = 200): JsonResponse
    {
        return $this->reply(['data' => $this->vista->detalle($publicacion, $request->user())], $status);
    }

    private function reply(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'no-store, private');
    }
}
