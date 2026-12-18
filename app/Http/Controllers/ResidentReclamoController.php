<?php

namespace App\Http\Controllers;

use App\Models\CategoriaReclamo;
use App\Models\Reclamo;
use App\Policies\ResidentAccess;
use App\Services\Bitacora;
use App\Services\CrearReclamo;
use App\Services\Notificaciones;
use App\Services\VistaReclamo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResidentReclamoController extends Controller
{
    private const UNKNOWN_VILLA = 'Elige una de tus villas.';

    private const FINISHED = 'Este reclamo ya terminó. Si el problema sigue, crea un reclamo nuevo.';

    public function __construct(
        private readonly VistaReclamo $vista,
        private readonly ResidentAccess $access,
        private readonly Bitacora $bitacora,
        private readonly Notificaciones $notificaciones,
    ) {
    }

    public function options(): JsonResponse
    {
        return $this->reply([
            'data' => CategoriaReclamo::query()->where('activa', true)->orderBy('nombre')
                ->get(['id', 'nombre', 'descripcion', 'clave', 'plazo_horas'])->all(),
            'horario_atencion' => DB::table('configuraciones')->where('clave', 'horario_atencion')->value('valor'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(
            [
                'villa_id' => ['required', 'integer', $this->ownVilla($request)],
                'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            ],
            ['villa_id.*' => self::UNKNOWN_VILLA, 'page.*' => 'Esa página no existe. Vuelve al inicio de tus reclamos.'],
        );
        $page = Reclamo::query()->with(['villa', 'categoria', 'fotos'])
            ->where('user_id', $request->user()->id)->where('villa_id', $input['villa_id'])
            ->orderByDesc('creado_en')->orderByDesc('id')->paginate(20);

        return $this->reply([
            'data' => $page->getCollection()->map($this->vista->resumen(...))->all(),
            'meta' => ['pagina' => $page->currentPage(), 'ultima_pagina' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, int $reclamo): JsonResponse
    {
        return $this->detail($this->own($request, $reclamo));
    }

    public function store(Request $request, CrearReclamo $crear): JsonResponse
    {
        $input = $request->validate(
            [
                'villa_id' => ['required', 'integer', $this->ownVilla($request)],
                'categoria_id' => ['required', 'integer', Rule::exists('categorias_reclamo', 'id')->where('activa', true)],
                'asunto' => ['required', 'string', 'max:80'],
                'descripcion' => ['required', 'string', 'max:1000'],
                'en_area_comun' => ['required', 'boolean'],
                'referencia' => ['nullable', 'required_if_accepted:en_area_comun', 'string', 'max:120'],
                'fotos' => ['sometimes', 'array', 'max:3'],
                'fotos.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            ],
            [
                'villa_id.*' => self::UNKNOWN_VILLA,
                'categoria_id.*' => 'Elige una de las categorías disponibles.',
                'asunto.max' => 'El asunto admite hasta 80 caracteres. Acórtalo.',
                'asunto.*' => 'Escribe el asunto.',
                'descripcion.max' => 'La descripción admite hasta 1000 caracteres. Acórtala.',
                'descripcion.*' => 'Describe el problema.',
                'en_area_comun.*' => 'Indica si el problema está en tu villa o en un área común.',
                'referencia.required_if_accepted' => 'Escribe dónde está el problema, por ejemplo «Parque central».',
                'referencia.*' => 'Describe el lugar en menos de 120 caracteres.',
                'fotos.max' => 'Puedes subir hasta 3 fotos. Quita algunas.',
                'fotos.*.*' => 'Cada foto debe ser JPG o PNG de hasta 5 MB.',
            ],
        );
        $categoria = CategoriaReclamo::query()->findOrFail($input['categoria_id']);
        $enAreaComun = $request->boolean('en_area_comun');
        $reclamo = $crear($request->user(), [
            'villa_id' => (int) $input['villa_id'],
            'asunto' => $input['asunto'],
            'descripcion' => $input['descripcion'],
            'en_area_comun' => $enAreaComun,
            'referencia' => $enAreaComun ? $input['referencia'] : null,
        ], $categoria, $input['fotos'] ?? []);

        return $this->detail($reclamo, 201);
    }

    public function message(Request $request, int $reclamo): JsonResponse
    {
        $input = $request->validate(
            ['texto' => ['required', 'string', 'max:1000']],
            ['texto.max' => 'El mensaje admite hasta 1000 caracteres. Acórtalo.', 'texto.*' => 'Escribe tu mensaje.'],
        );
        $model = DB::transaction(function () use ($request, $reclamo, $input): Reclamo {
            // Locked so no message lands after the claim is closed.
            $model = $this->own($request, $reclamo, lock: true);
            if ($model->esFinal()) {
                throw ValidationException::withMessages(['texto' => self::FINISHED]);
            }
            $mensaje = DB::table('mensajes_reclamo')->insertGetId([
                'reclamo_id' => $model->id, 'user_id' => $request->user()->id, 'texto' => $input['texto'], 'creado_en' => now(),
            ]);
            // The message itself is immutable; the trail only points to it.
            $this->bitacora->registrar($request->user()->id, 'reclamo.mensaje', 'reclamo', $model->id, nuevo: ['mensaje_id' => $mensaje]);
            $this->notificaciones->avisarAdministracion("Mensaje nuevo en el reclamo #{$model->id}", $input['texto'], $model);

            return $model;
        });

        return $this->detail($model, 201);
    }

    public function rate(Request $request, int $reclamo): JsonResponse
    {
        $input = $request->validate(
            [
                'estrellas' => ['required', 'integer', 'between:1,5'],
                'comentario' => ['nullable', 'string', 'max:500'],
            ],
            ['estrellas.*' => 'Elige de 1 a 5 estrellas.', 'comentario.*' => 'El comentario admite hasta 500 caracteres. Acórtalo.'],
        );
        $model = $this->own($request, $reclamo);
        DB::transaction(function () use ($request, $model, $input): void {
            // Conditional update: two simultaneous ratings keep only the first.
            $rated = Reclamo::query()->whereKey($model->id)->where('estado', Reclamo::RESUELTO)->whereNull('calificacion')
                ->update(['calificacion' => $input['estrellas'], 'comentario_calificacion' => $input['comentario'] ?? null]);
            if ($rated === 0) {
                throw ValidationException::withMessages(['estrellas' => 'Solo puedes calificar una vez un reclamo resuelto.']);
            }
            $this->bitacora->registrar($request->user()->id, 'reclamo.calificado', 'reclamo', $model->id, nuevo: ['calificacion' => (int) $input['estrellas']]);
        });

        return $this->detail($model->refresh());
    }

    private function ownVilla(Request $request): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
            if (! is_numeric($value) || ! $this->access->villas($request->user())->whereKey((int) $value)->exists()) {
                $fail(self::UNKNOWN_VILLA);
            }
        };
    }

    private function own(Request $request, int $id, bool $lock = false): Reclamo
    {
        $reclamo = Reclamo::query()->where('user_id', $request->user()->id)
            ->whereIn('villa_id', $this->access->villas($request->user())->select('id'))
            ->when($lock, fn ($query) => $query->lockForUpdate())->find($id);
        abort_if($reclamo === null, 404, 'No encontramos este reclamo. Vuelve a tu lista de reclamos.');

        return $reclamo;
    }

    private function detail(Reclamo $reclamo, int $status = 200): JsonResponse
    {
        return $this->reply(['data' => $this->vista->detalle($reclamo)], $status);
    }

    private function reply(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'no-store, private');
    }
}
