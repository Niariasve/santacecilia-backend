<?php

namespace App\Services;

use App\Models\CategoriaReclamo;
use App\Models\Reclamo;
use App\Models\User;
use App\Services\Concerns\ExigeAdministrador;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What the administration does with claims. The panel will call these;
 * authorization, transitions and audit live here, not in a controller.
 * State rules: docs/decisiones/002.
 */
class GestionReclamos
{
    use ExigeAdministrador;

    private const ZONA = 'America/Guayaquil';

    public function __construct(private readonly Bitacora $bitacora, private readonly Notificaciones $notificaciones)
    {
    }

    /** First intentional opening assigns a new claim; later ones change nothing (RF-TK-06). */
    public function abrir(User $actor, Reclamo $reclamo): Reclamo
    {
        $this->exigirAdministrador($actor);

        return DB::transaction(function () use ($actor, $reclamo): Reclamo {
            $actual = $this->bloquear($reclamo);
            if ($actual->estado === Reclamo::NUEVO) {
                $this->cambiar($actor, $actual, Reclamo::ASIGNADO, 'reclamo.asignado');
            }

            return $actual;
        });
    }

    public function ponerEnProgreso(User $actor, Reclamo $reclamo, ?string $detalle = null): Reclamo
    {
        $this->exigirAdministrador($actor);
        $detalle = $detalle === null || trim($detalle) === '' ? null : $this->texto('detalle', $detalle);

        return $this->transicion($actor, $reclamo, [Reclamo::ASIGNADO, Reclamo::EN_ESPERA], Reclamo::EN_PROGRESO, 'reclamo.en_progreso', $detalle);
    }

    public function ponerEnEspera(User $actor, Reclamo $reclamo, string $motivo): Reclamo
    {
        $this->exigirAdministrador($actor);
        $motivo = $this->texto('motivo', $motivo);

        return $this->transicion($actor, $reclamo, [Reclamo::ASIGNADO, Reclamo::EN_PROGRESO], Reclamo::EN_ESPERA, 'reclamo.en_espera', $motivo);
    }

    public function rechazar(User $actor, Reclamo $reclamo, string $motivo): Reclamo
    {
        $this->exigirAdministrador($actor);

        return $this->rechazarPorDesvinculo($actor, $reclamo, $motivo);
    }

    /**
     * Rejection caused by an unlink (GestionVinculos), which already checked who
     * may do it: the administration, or the resident deleting their own account.
     */
    public function rechazarPorDesvinculo(User $actor, Reclamo $reclamo, string $motivo): Reclamo
    {
        $motivo = $this->texto('motivo', $motivo);
        $abiertos = [Reclamo::NUEVO, Reclamo::ASIGNADO, Reclamo::EN_PROGRESO, Reclamo::EN_ESPERA];

        return $this->transicion($actor, $reclamo, $abiertos, Reclamo::RECHAZADO, 'reclamo.rechazado', $motivo);
    }

    public function resolver(User $actor, Reclamo $reclamo, string $respuesta, UploadedFile $evidencia): Reclamo
    {
        $this->exigirAdministrador($actor);
        $respuesta = $this->texto('respuesta', $respuesta);
        Validator::make(['evidencia' => $evidencia], ['evidencia' => ['file', 'mimes:jpg,jpeg,png', 'max:5120']], [
            'evidencia.*' => 'La foto de evidencia debe ser JPG o PNG de hasta 5 MB.',
        ])->validate();
        $ruta = $evidencia->store('reclamos', Reclamo::DISK);
        if ($ruta === false) {
            throw ValidationException::withMessages(['evidencia' => 'No pudimos guardar la foto. Inténtalo de nuevo.']);
        }

        try {
            return $this->transicion(
                $actor,
                $reclamo,
                [Reclamo::ASIGNADO, Reclamo::EN_PROGRESO],
                Reclamo::RESUELTO,
                'reclamo.resuelto',
                null,
                ['respuesta' => $respuesta, 'ruta_evidencia' => $ruta]
            );
        } catch (\Throwable $exception) {
            Storage::disk(Reclamo::DISK)->delete($ruta);

            throw $exception;
        }
    }

    public function priorizar(User $actor, Reclamo $reclamo, string $prioridad): void
    {
        $this->exigirAdministrador($actor);
        Validator::make(['prioridad' => $prioridad], ['prioridad' => ['required', Rule::in(Reclamo::PRIORIDADES)]], [
            'prioridad.*' => 'Elige prioridad baja, media, alta o urgente.',
        ])->validate();

        DB::transaction(function () use ($actor, $reclamo, $prioridad): void {
            $actual = $this->bloquear($reclamo);
            $anterior = $actual->prioridad;
            $actual->update(['prioridad' => $prioridad]);
            $this->bitacora->registrar($actor->id, 'reclamo.priorizado', 'reclamo', $actual->id, ['prioridad' => $anterior], ['prioridad' => $prioridad]);
        });
    }

    public function responder(User $actor, Reclamo $reclamo, string $texto): void
    {
        $this->exigirAdministrador($actor);
        $texto = $this->texto('texto', $texto);

        DB::transaction(function () use ($actor, $reclamo, $texto): void {
            $actual = $this->bloquear($reclamo);
            if ($actual->esFinal()) {
                throw ValidationException::withMessages(['texto' => 'Este reclamo ya terminó y su conversación quedó en lectura.']);
            }
            DB::table('mensajes_reclamo')->insert([
                'reclamo_id' => $actual->id, 'user_id' => $actor->id, 'de_administracion' => true, 'texto' => $texto, 'creado_en' => now(),
            ]);
            $this->bitacora->registrar($actor->id, 'reclamo.respondido', 'reclamo', $actual->id, nuevo: ['texto' => $texto]);
            $this->notificaciones->avisar(
                $actual->user_id,
                'reclamo',
                "Nuevo mensaje en tu reclamo #{$actual->id}",
                Str::limit($texto, 255),
                $actual->villa_id,
                'reclamo',
                $actual->id,
            );
        });
    }

    /**
     * Inbox of RF-TK-07. Filters: estado, categoria_id, prioridad, desde,
     * hasta (dates) and vencidos. A paused claim is not overdue.
     */
    public function bandeja(User $actor, array $filtros = []): Collection
    {
        $this->exigirAdministrador($actor);

        $filtros = Validator::make($filtros, [
            'estado' => ['nullable', Rule::in(Reclamo::ESTADOS)],
            'categoria_id' => ['nullable', 'integer'],
            'prioridad' => ['nullable', Rule::in(Reclamo::PRIORIDADES)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'vencidos' => ['nullable', Rule::in([true, false, 1, 0, '1', '0', 'true', 'false'])],
        ], [
            'estado.*' => 'Elige un estado de la lista.',
            'categoria_id.*' => 'Elige una categoría de la lista.',
            'prioridad.*' => 'Elige prioridad baja, media, alta o urgente.',
            'desde.*' => 'Escribe la fecha inicial como año-mes-día.',
            'hasta.*' => 'Escribe la fecha final como año-mes-día.',
            'vencidos.*' => 'Elige si quieres ver solo los vencidos.',
        ])->validate();
        // Days are read in the neighbourhood's time and compared with stored UTC.
        $dia = fn (string $fecha): Carbon => Carbon::createFromFormat('Y-m-d', $fecha, self::ZONA);

        return Reclamo::query()
            ->when($filtros['estado'] ?? null, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($filtros['categoria_id'] ?? null, fn ($query, $id) => $query->where('categoria_id', $id))
            ->when($filtros['prioridad'] ?? null, fn ($query, $prioridad) => $query->where('prioridad', $prioridad))
            ->when($filtros['desde'] ?? null, fn ($query, $desde) => $query->where('creado_en', '>=', $dia($desde)->startOfDay()->utc()))
            ->when($filtros['hasta'] ?? null, fn ($query, $hasta) => $query->where('creado_en', '<=', $dia($hasta)->endOfDay()->utc()))
            ->when(filter_var($filtros['vencidos'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($query) => $query->whereNotIn('estado', Reclamo::FINALES)
                ->whereNull('pausado_en')->where('vence_en', '<', now()))
            ->orderByDesc('creado_en')->orderByDesc('id')->get();
    }

    public function crearCategoria(User $actor, array $datos): CategoriaReclamo
    {
        $this->exigirAdministrador($actor);
        $datos = $this->validarCategoria($datos);

        return DB::transaction(function () use ($actor, $datos): CategoriaReclamo {
            $categoria = CategoriaReclamo::query()->create($datos);
            $this->bitacora->registrar($actor->id, 'categoria.creada', 'categoria_reclamo', $categoria->id, nuevo: $datos);

            return $categoria;
        });
    }

    /** A new deadline applies only to new claims (HU-TK-07). */
    public function actualizarCategoria(User $actor, CategoriaReclamo $categoria, array $datos): CategoriaReclamo
    {
        $this->exigirAdministrador($actor);
        $datos = $this->validarCategoria($datos, $categoria);

        return DB::transaction(function () use ($actor, $categoria, $datos): CategoriaReclamo {
            $anterior = $categoria->only(array_keys($datos));
            $categoria->update($datos);
            $this->bitacora->registrar($actor->id, 'categoria.cambiada', 'categoria_reclamo', $categoria->id, $anterior, $datos);

            return $categoria;
        });
    }

    public function eliminarCategoria(User $actor, CategoriaReclamo $categoria): void
    {
        $this->exigirAdministrador($actor);

        DB::transaction(function () use ($actor, $categoria): void {
            if (Reclamo::query()->where('categoria_id', $categoria->id)->exists()) {
                throw ValidationException::withMessages(['categoria' => 'Hay reclamos con esta categoría. Desactívala en vez de borrarla.']);
            }
            $this->bitacora->registrar($actor->id, 'categoria.eliminada', 'categoria_reclamo', $categoria->id, $categoria->only(['nombre', 'plazo_horas']));
            $categoria->delete();
        });
    }

    public function definirHorario(User $actor, string $horario): void
    {
        $this->exigirAdministrador($actor);
        $horario = $this->texto('horario', $horario, 500);

        DB::transaction(function () use ($actor, $horario): void {
            $anterior = DB::table('configuraciones')->where('clave', 'horario_atencion')->value('valor');
            DB::table('configuraciones')->updateOrInsert(['clave' => 'horario_atencion'], ['valor' => $horario]);
            // Settings have no numeric id; the key travels in the values.
            $this->bitacora->registrar(
                $actor->id,
                'configuracion.cambiada',
                'configuracion',
                0,
                ['horario_atencion' => $anterior],
                ['horario_atencion' => $horario]
            );
        });
    }

    private function validarCategoria(array $datos, ?CategoriaReclamo $actual = null): array
    {
        // Partial changes keep the stored values, so the rules must see them.
        if ($actual !== null) {
            $datos += ['nombre' => $actual->nombre, 'plazo_horas' => $actual->plazo_horas];
        }

        return Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:60', function (string $attribute, mixed $value, \Closure $fail) use ($actual): void {
                $repetido = CategoriaReclamo::query()->get(['id', 'nombre'])->contains(
                    fn (CategoriaReclamo $c): bool => $c->id !== $actual?->id && mb_strtolower($c->nombre) === mb_strtolower((string) $value),
                );
                if ($repetido) {
                    $fail('Ya existe una categoría con ese nombre. Usa otro.');
                }
            }],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:160'],
            'clave' => ['sometimes', 'nullable', 'string', 'max:40'],
            'plazo_horas' => ['required', 'integer', 'between:1,8760'],
            'activa' => ['sometimes', 'boolean'],
        ], [
            'nombre.*' => 'Escribe un nombre de hasta 60 caracteres.',
            'descripcion.*' => 'La descripción admite hasta 160 caracteres.',
            'clave.*' => 'La clave del icono admite hasta 40 caracteres.',
            'plazo_horas.*' => 'Escribe el plazo en horas, de 1 a 8760.',
        ])->validate();
    }

    private function texto(string $campo, string $texto, int $maximo = 1000): string
    {
        $texto = trim($texto);
        Validator::make([$campo => $texto], [$campo => ['required', 'string', "max:{$maximo}"]], [
            "{$campo}.required" => 'Escribe el texto antes de guardar.',
            "{$campo}.max" => "Admite hasta {$maximo} caracteres. Acórtalo.",
        ])->validate();

        return $texto;
    }

    private function bloquear(Reclamo $reclamo): Reclamo
    {
        return Reclamo::query()->lockForUpdate()->findOrFail($reclamo->id);
    }

    /** @param array<int, string> $desde */
    private function transicion(User $actor, Reclamo $reclamo, array $desde, string $hacia, string $accion, ?string $detalle = null, array $extra = []): Reclamo
    {
        return DB::transaction(function () use ($actor, $reclamo, $desde, $hacia, $accion, $detalle, $extra): Reclamo {
            $actual = $this->bloquear($reclamo);
            if (! in_array($actual->estado, $desde, true)) {
                throw ValidationException::withMessages(['estado' => "Un reclamo «{$actual->estado}» no puede pasar a «{$hacia}»."]);
            }
            $this->cambiar($actor, $actual, $hacia, $accion, $detalle, $extra);

            return $actual;
        });
    }

    private function cambiar(User $actor, Reclamo $reclamo, string $hacia, string $accion, ?string $detalle = null, array $extra = []): void
    {
        $anterior = $reclamo->estado;
        $reloj = [];
        if ($hacia === Reclamo::EN_ESPERA) {
            $reloj = ['pausado_en' => now()];
        } elseif ($reclamo->pausado_en !== null) {
            // The waiting time does not count against the deadline.
            $reloj = ['pausado_en' => null, 'vence_en' => $reclamo->vence_en->addSeconds((int) $reclamo->pausado_en->diffInSeconds(now()))];
        }
        $reclamo->update(['estado' => $hacia, ...$reloj, ...$extra]);
        $reclamo->registrarEvento($actor->id, $detalle);
        $this->bitacora->registrar(
            $actor->id,
            $accion,
            'reclamo',
            $reclamo->id,
            ['estado' => $anterior],
            ['estado' => $hacia, ...array_filter(['detalle' => $detalle]), ...$extra]
        );
        $this->notificaciones->avisar(
            $reclamo->user_id,
            'reclamo',
            "Tu reclamo #{$reclamo->id} está en «{$hacia}»",
            Str::limit($extra['respuesta'] ?? $detalle ?? 'Revisa el avance en la línea de tiempo de tu reclamo.', 255),
            $reclamo->villa_id,
            'reclamo',
            $reclamo->id,
        );
    }
}
