<?php

namespace App\Services;

use App\Models\Comentario;
use App\Models\ImagenPublicacion;
use App\Models\Publicacion;
use App\Models\User;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What the administration does with publications. The panel will call these;
 * authorization, validation and audit live here, not in a controller.
 */
class GestionPublicaciones
{
    use ExigeAdministrador;

    public const FILTROS = ['reportados', 'visibles', 'ocultos'];

    public function __construct(private readonly Bitacora $bitacora, private readonly Notificaciones $notificaciones)
    {
    }

    /** @param array<int, UploadedFile> $imagenes */
    public function crear(User $actor, array $datos, array $imagenes = []): Publicacion
    {
        $this->exigirAdministrador($actor);
        $datos = $this->validated($datos, $imagenes);
        $rutas = $this->storeImages($imagenes);

        try {
            return DB::transaction(function () use ($actor, $datos, $rutas): Publicacion {
                $publicacion = Publicacion::query()->create(['autor_id' => $actor->id, 'publicar_en' => now(), ...$datos]);
                $this->attachImages($publicacion, $rutas);
                $this->bitacora->registrar($actor->id, 'publicacion.creada', 'publicacion', $publicacion->id, nuevo: $this->snapshot($publicacion));
                // A scheduled publication is announced by notificaciones:publicaciones when it becomes visible.
                $this->notificaciones->anunciarPublicaciones();

                return $publicacion;
            });
        } catch (\Throwable $exception) {
            // Keep no orphan file when the record could not be saved.
            Storage::disk(ImagenPublicacion::DISK)->delete($rutas);

            throw $exception;
        }
    }

    /**
     * Replaces the content. Null images keep the current ones and an empty list
     * removes them; old files are kept because the audit trail refers to them.
     *
     * @param array<int, UploadedFile>|null $imagenes
     */
    public function editar(User $actor, Publicacion $publicacion, array $datos, ?array $imagenes = null): Publicacion
    {
        $this->exigirAdministrador($actor);
        $datos = $this->validated($datos, $imagenes ?? [], $publicacion);
        $rutas = $this->storeImages($imagenes ?? []);

        try {
            return DB::transaction(function () use ($actor, $publicacion, $datos, $imagenes, $rutas): Publicacion {
                $actual = $this->lockActive($publicacion);
                $anterior = $this->snapshot($actual);
                $actual->update(['publicar_en' => $actual->publicar_en, ...$datos, 'editada_en' => now()]);
                if ($imagenes !== null) {
                    $actual->imagenes()->delete();
                    $this->attachImages($actual, $rutas);
                }
                $this->bitacora->registrar($actor->id, 'publicacion.editada', 'publicacion', $actual->id, $anterior, $this->snapshot($actual));

                return $actual;
            });
        } catch (\Throwable $exception) {
            Storage::disk(ImagenPublicacion::DISK)->delete($rutas);

            throw $exception;
        }
    }

    public function retirar(User $actor, Publicacion $publicacion): void
    {
        $this->exigirAdministrador($actor);
        DB::transaction(function () use ($actor, $publicacion): void {
            $actual = $this->lockActive($publicacion);
            $anterior = $this->snapshot($actual);
            $actual->update(['retirada_en' => now()]);
            $this->bitacora->registrar($actor->id, 'publicacion.retirada', 'publicacion', $actual->id, $anterior);
        });
    }

    public function responder(User $actor, Comentario $comentario, string $texto): Comentario
    {
        $this->exigirAdministrador($actor);
        $texto = trim($texto);
        Validator::make(['texto' => $texto], ['texto' => ['required', 'string', 'max:1000']], [
            'texto.required' => 'Escribe la respuesta.',
            'texto.max' => 'La respuesta admite hasta 1000 caracteres. Acórtala.',
        ])->validate();

        $publicacion = Publicacion::query()->findOrFail($comentario->publicacion_id);
        if (! $publicacion->comentarios_activos || $publicacion->retirada_en !== null) {
            throw ValidationException::withMessages(['texto' => 'La publicación no admite respuestas. Activa los comentarios para responder.']);
        }
        if ($comentario->respuesta_a_id !== null || Comentario::query()->visibles()->whereKey($comentario->id)->doesntExist()) {
            throw ValidationException::withMessages(['texto' => 'Solo se responden comentarios visibles de residentes.']);
        }

        return DB::transaction(function () use ($actor, $publicacion, $comentario, $texto): Comentario {
            $respuesta = $publicacion->comentarios()->create([
                'user_id' => $actor->id, 'respuesta_a_id' => $comentario->id, 'de_administracion' => true,
                'texto' => $texto, 'creado_en' => now(),
            ]);
            $this->bitacora->registrar($actor->id, 'comentario.respondido', 'comentario', $respuesta->id, nuevo: ['texto' => $texto]);
            $this->notificaciones->avisar(
                $comentario->user_id,
                'publicacion',
                'La administración respondió tu comentario',
                Str::limit($texto, 255),
                null,
                'publicacion',
                $publicacion->id,
            );

            return $respuesta;
        });
    }

    /**
     * Residents' comments for moderation, with the author's full name and villas.
     * Reported ones put the most reported first (RF-FN-15).
     */
    public function comentarios(User $actor, string $filtro = 'reportados'): Paginator
    {
        $this->exigirAdministrador($actor);
        Validator::make(['filtro' => $filtro], ['filtro' => ['required', Rule::in(self::FILTROS)]], ['filtro.*' => 'Elige uno de los filtros.'])->validate();

        return Comentario::query()->where('de_administracion', false)
            ->with(['autor.villas', 'publicacion', 'reportes', 'ocultador'])->withCount('reportes')
            ->when($filtro === 'ocultos', fn ($query) => $query->whereNotNull('oculto_en')->orderByDesc('oculto_en'))
            ->when($filtro !== 'ocultos', fn ($query) => $query->whereNull('oculto_en'))
            ->when($filtro === 'reportados', fn ($query) => $query->has('reportes')->orderByDesc('reportes_count'))
            ->orderByDesc('creado_en')->orderByDesc('id')
            ->simplePaginate(50)->withQueryString();
    }

    public function ocultar(User $actor, Comentario $comentario): void
    {
        $this->exigirAdministrador($actor);
        DB::transaction(function () use ($actor, $comentario): void {
            $actual = Comentario::query()->lockForUpdate()->findOrFail($comentario->id);
            if ($actual->oculto_en !== null) {
                return;
            }
            $actual->update(['oculto_en' => now(), 'oculto_por' => $actor->id]);
            $this->bitacora->registrar($actor->id, 'comentario.oculto', 'comentario', $actual->id, ['texto' => $actual->texto, 'user_id' => $actual->user_id]);
        });
    }

    /** Every current owner, with the confirmation date or null (RF-FN-10). */
    public function confirmaciones(User $actor, Publicacion $publicacion): Collection
    {
        $this->exigirAdministrador($actor);

        return DB::table('villa_ownerships')
            ->join('users', 'users.id', '=', 'villa_ownerships.user_id')
            ->join('villas', 'villas.id', '=', 'villa_ownerships.villa_id')
            ->leftJoin('enterados', fn ($join) => $join->on('enterados.user_id', '=', 'users.id')->where('enterados.publicacion_id', $publicacion->id))
            ->whereNull('villa_ownerships.ended_at')
            ->orderBy('users.name')->orderBy('villas.id')
            ->get(['users.id as user_id', 'users.name', 'villas.stage', 'villas.block', 'villas.number', 'enterados.confirmado_en']);
    }

    /** @param array<int, UploadedFile> $imagenes */
    private function validated(array $datos, array $imagenes, ?Publicacion $actual = null): array
    {
        // Omitted fields keep their stored value, so the rules must see it.
        if ($actual !== null) {
            $datos += [
                'vigente_hasta' => $actual->vigente_hasta?->toIso8601String(),
                'evento_en' => $actual->evento_en?->toIso8601String(),
                'evento_lugar' => $actual->evento_lugar,
            ];
            if (($datos['categoria'] ?? null) !== 'convocatoria') {
                $datos['evento_en'] = $datos['evento_lugar'] = null;
            }
        }
        $datos = Validator::make([...$datos, 'imagenes' => $imagenes], [
            'categoria' => ['required', Rule::in(Publicacion::CATEGORIAS)],
            'titulo' => ['required', 'string', 'max:120'],
            'texto' => ['required', 'string', 'max:2500'],
            'publicar_en' => ['nullable', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after:now'],
            'fijada' => ['sometimes', 'boolean'],
            'comentarios_activos' => ['sometimes', 'boolean'],
            'pide_enterado' => ['sometimes', 'boolean'],
            'evento_en' => ['nullable', 'date', 'required_with:evento_lugar', Rule::prohibitedIf(($datos['categoria'] ?? null) !== 'convocatoria')],
            'evento_lugar' => ['nullable', 'string', 'max:120', 'required_with:evento_en'],
            'imagenes' => ['array', 'max:10'],
            'imagenes.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'categoria.*' => 'Elige una categoría.',
            'titulo.required' => 'Escribe el título.',
            'titulo.max' => 'El título admite hasta 120 caracteres. Acórtalo.',
            'texto.required' => 'Escribe el texto de la publicación.',
            'texto.max' => 'El texto admite hasta 2500 caracteres. Acórtalo.',
            'publicar_en.*' => 'Revisa la fecha de publicación.',
            'vigente_hasta.*' => 'La vigencia debe terminar en el futuro. Elige otra fecha.',
            'evento_en.prohibited' => 'Solo las convocatorias llevan fecha y lugar del evento.',
            'evento_en.*' => 'Escribe la fecha y hora del evento.',
            'evento_lugar.*' => 'Escribe el lugar del evento en menos de 120 caracteres.',
            'imagenes.max' => 'Puedes subir hasta 10 imágenes. Quita algunas.',
            'imagenes.*.*' => 'Cada imagen debe ser JPG o PNG de hasta 5 MB.',
        ])->validate();
        unset($datos['imagenes']);

        $publicada = $actual !== null && $actual->publicar_en->isPast();
        $publicarEn = isset($datos['publicar_en']) ? Carbon::parse($datos['publicar_en']) : null;
        if ($publicada && $publicarEn !== null && $publicarEn->getTimestamp() !== $actual->publicar_en->getTimestamp()) {
            throw ValidationException::withMessages(['publicar_en' => 'Ya está publicada y no se puede reprogramar. Retírala y crea otra.']);
        }
        $inicio = $publicarEn ?? $actual?->publicar_en ?? now();
        if (isset($datos['vigente_hasta']) && Carbon::parse($datos['vigente_hasta'])->lessThanOrEqualTo($inicio)) {
            throw ValidationException::withMessages(['vigente_hasta' => 'La vigencia debe terminar después de publicarse. Elige otra fecha.']);
        }
        if ($datos['categoria'] !== 'convocatoria') {
            $datos['evento_en'] = null;
            $datos['evento_lugar'] = null;
        }

        foreach (['publicar_en', 'vigente_hasta', 'evento_en'] as $campo) {
            if (isset($datos[$campo])) {
                $datos[$campo] = Carbon::parse($datos[$campo])->setTimezone(config('app.timezone'));
            }
        }
        if (array_key_exists('publicar_en', $datos) && $datos['publicar_en'] === null) {
            unset($datos['publicar_en']);
        }

        return $datos;
    }

    private function lockActive(Publicacion $publicacion): Publicacion
    {
        $actual = Publicacion::query()->lockForUpdate()->findOrFail($publicacion->id);
        if ($actual->retirada_en !== null) {
            throw ValidationException::withMessages(['publicacion' => 'Esta publicación ya fue retirada. Crea una nueva.']);
        }

        return $actual;
    }

    /**
     * @param array<int, UploadedFile> $imagenes
     * @return array<int, string>
     */
    private function storeImages(array $imagenes): array
    {
        $rutas = [];
        foreach ($imagenes as $imagen) {
            $ruta = $imagen->store('publicaciones', ImagenPublicacion::DISK);
            if ($ruta === false) {
                Storage::disk(ImagenPublicacion::DISK)->delete($rutas);
                throw ValidationException::withMessages(['imagenes' => 'No pudimos guardar las imágenes. Inténtalo de nuevo.']);
            }
            $rutas[] = $ruta;
        }

        return $rutas;
    }

    private function attachImages(Publicacion $publicacion, array $rutas): void
    {
        foreach ($rutas as $orden => $ruta) {
            $publicacion->imagenes()->create(['ruta' => $ruta, 'orden' => $orden]);
        }
    }

    private function snapshot(Publicacion $publicacion): array
    {
        return [
            ...$publicacion->only(['categoria', 'titulo', 'texto', 'fijada', 'comentarios_activos', 'pide_enterado', 'evento_lugar']),
            'publicar_en' => $publicacion->publicar_en?->toIso8601String(),
            'vigente_hasta' => $publicacion->vigente_hasta?->toIso8601String(),
            'evento_en' => $publicacion->evento_en?->toIso8601String(),
            'imagenes' => $publicacion->imagenes()->pluck('ruta')->all(),
        ];
    }
}
