<?php

namespace App\Http\Controllers;

use App\Models\Comentario;
use App\Models\Publicacion;
use App\Services\VistaPublicacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResidentPublicacionController extends Controller
{
    private const UNAVAILABLE = 'Esta publicación ya no está disponible. Vuelve a Noticias.';

    public function __construct(private readonly VistaPublicacion $vista)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(
            [
                'categoria' => ['sometimes', 'string', Rule::in(Publicacion::CATEGORIAS)],
                'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            ],
            [
                'categoria.*' => 'Elige una de las categorías de Noticias.',
                'page.*' => 'Esa página no existe. Vuelve al inicio de Noticias.',
            ],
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

    public function react(Request $request, int $publicacion): JsonResponse
    {
        $input = $request->validate(
            ['reaccion' => ['required', 'string', Rule::in(Publicacion::REACCIONES)]],
            ['reaccion.*' => 'Elige «Me gusta» o «Útil».'],
        );
        $model = $this->visible($publicacion);
        DB::table('reacciones')->upsert(
            [['publicacion_id' => $model->id, 'user_id' => $request->user()->id, 'tipo' => $input['reaccion']]],
            ['publicacion_id', 'user_id'],
            ['tipo'],
        );

        return $this->detail($request, $model);
    }

    public function unreact(Request $request, int $publicacion): JsonResponse
    {
        $model = $this->visible($publicacion);
        DB::table('reacciones')->where('publicacion_id', $model->id)->where('user_id', $request->user()->id)->delete();

        return $this->detail($request, $model);
    }

    public function acknowledge(Request $request, int $publicacion): JsonResponse
    {
        $model = $this->visible($publicacion);
        if (! $model->pide_enterado) {
            throw ValidationException::withMessages(['enterado' => 'Esta publicación no pide confirmación.']);
        }
        // The first confirmation keeps its date.
        DB::table('enterados')->insertOrIgnore(['publicacion_id' => $model->id, 'user_id' => $request->user()->id, 'confirmado_en' => now()]);

        return $this->detail($request, $model);
    }

    public function comment(Request $request, int $publicacion): JsonResponse
    {
        $input = $request->validate(
            ['texto' => ['required', 'string', 'max:1000']],
            ['texto.max' => 'El comentario admite hasta 1000 caracteres. Acórtalo.', 'texto.*' => 'Escribe tu comentario.'],
        );
        $model = $this->visible($publicacion);
        if (! $model->comentarios_activos) {
            throw ValidationException::withMessages(['texto' => 'La administración desactivó los comentarios de esta publicación.']);
        }
        $model->comentarios()->create(['user_id' => $request->user()->id, 'texto' => $input['texto'], 'creado_en' => now()]);

        return $this->detail($request, $model, 201);
    }

    public function report(Request $request, int $comentario): Response
    {
        $input = $request->validate(
            [
                'motivo' => ['required', 'string', Rule::in(Comentario::MOTIVOS)],
                'detalle' => ['nullable', 'required_if:motivo,otro', 'string', 'max:255'],
            ],
            [
                'motivo.*' => 'Elige por qué reportas el comentario.',
                'detalle.required_if' => 'Cuéntanos el motivo del reporte.',
                'detalle.*' => 'Describe el motivo en menos de 255 caracteres.',
            ],
        );
        $model = Comentario::query()->visibles()->find($comentario);
        abort_if(
            $model === null || Publicacion::query()->visibles()->whereKey($model->publicacion_id)->doesntExist(),
            404,
            'Este comentario ya no está disponible. Vuelve a abrir la publicación.'
        );
        if ($model->user_id === $request->user()->id || $model->de_administracion) {
            throw ValidationException::withMessages(['comentario' => 'Solo puedes reportar comentarios de otros residentes.']);
        }
        // A repeated report keeps the first one.
        DB::table('reportes_comentario')->insertOrIgnore([
            'comentario_id' => $model->id, 'user_id' => $request->user()->id, 'motivo' => $input['motivo'],
            'detalle' => $input['motivo'] === 'otro' ? $input['detalle'] : null, 'creado_en' => now(),
        ]);

        return response()->noContent();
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
