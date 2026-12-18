<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Publicacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** In-app notification center (RF-NT-01, RF-NT-04). Push delivery is a separate channel. */
class Notificaciones
{
    public const CATEGORIAS = ['reclamo', 'pago', 'factura', 'publicacion'];

    private const RECORDATORIO = 'Recordatorio de pago';

    private const MORA = 'Alícuota vencida';

    /**
     * Records one notification for each user. Meant to run inside the transaction
     * of the change it reports, so a rollback leaves no notice behind.
     *
     * @param int|array<int, int> $userIds
     */
    public function avisar(
        int|array $userIds,
        string $categoria,
        string $titulo,
        string $mensaje,
        ?int $villaId = null,
        ?string $objetoTipo = null,
        ?int $objetoId = null,
    ): void {
        $filas = [];
        foreach (array_values(array_unique((array) $userIds)) as $userId) {
            $filas[] = [
                'user_id' => $userId, 'categoria' => $categoria, 'titulo' => $titulo, 'mensaje' => $mensaje,
                'villa_id' => $villaId, 'objeto_tipo' => $objetoTipo, 'objeto_id' => $objetoId, 'creado_en' => now(),
            ];
        }
        foreach (array_chunk($filas, 200) as $lote) {
            DB::table('notificaciones')->insert($lote);
        }
    }

    /**
     * Owners who may see a charge (docs/decisiones/002): a new owner never hears
     * about charges generated before the previous owner left.
     *
     * @return array<int, int>
     */
    public function propietariosDe(Cargo $cargo): array
    {
        $estado = app(EstadoDeCuenta::class);

        return DB::table('villa_ownerships')->where('villa_id', $cargo->villa_id)->whereNull('ended_at')->pluck('user_id')
            ->filter(fn (int $userId): bool => $estado->cargosVisibles($cargo->villa_id, User::query()->findOrFail($userId))->whereKey($cargo->id)->exists())
            ->values()->all();
    }

    /**
     * Announces each publication that is visible and was not announced yet, to every
     * resident (RF-FN-03, RF-NT-01). Withdrawn and expired ones are never announced.
     */
    public function anunciarPublicaciones(): int
    {
        return DB::transaction(function (): int {
            $pendientes = Publicacion::query()->visibles()->whereNull('notificada_en')->orderBy('id')->lockForUpdate()->get();
            if ($pendientes->isEmpty()) {
                return 0;
            }
            $residentes = $this->residentes();
            foreach ($pendientes as $publicacion) {
                $this->avisar($residentes, 'publicacion', $publicacion->titulo, Str::limit($publicacion->texto, 200), null, 'publicacion', $publicacion->id);
            }
            Publicacion::query()->whereKey($pendientes->modelKeys())->update(['notificada_en' => now()]);

            return $pendientes->count();
        });
    }

    /**
     * Payment reminder before the due date and one late notice afterwards, once per
     * charge, to the owners who can see it (RF-AL-11). Charges under review or paid
     * are left alone. Returns how many charges were announced.
     */
    public function recordarPagos(): int
    {
        $dias = app(Alicuotas::class)->diasRecordatorio();
        $proximos = Cargo::query()->where('estado', Cargo::PENDIENTE)
            ->where('vence_en', '>', now())->where('vence_en', '<=', now()->addDays($dias));
        // A pending charge past its due date is overdue even before the hourly run stores it.
        $vencidos = Cargo::query()->where(fn ($query) => $query->where('estado', Cargo::VENCIDA)
            ->orWhere(fn ($pendiente) => $pendiente->where('estado', Cargo::PENDIENTE)->where('vence_en', '<=', now())));

        return $this->avisarCargos($proximos, self::RECORDATORIO, fn (Cargo $cargo): string => "Tu {$this->nombreLargo($cargo)} vence el {$this->fecha($cargo)}.")
            + $this->avisarCargos($vencidos, self::MORA, fn (Cargo $cargo): string => "Tu {$this->nombreLargo($cargo)} venció el {$this->fecha($cargo)}. Págala cuanto antes.");
    }

    private function avisarCargos(Builder $query, string $titulo, \Closure $mensaje): int
    {
        $query->whereNotExists(fn ($previo) => $previo->from('notificaciones')->where('notificaciones.objeto_tipo', 'cargo')
            ->whereColumn('notificaciones.objeto_id', 'cargos.id')->where('notificaciones.titulo', $titulo));
        $anunciados = 0;
        foreach ($query->orderBy('id')->get() as $cargo) {
            $propietarios = $this->propietariosDe($cargo);
            if ($propietarios === []) {
                continue;
            }
            $this->avisar($propietarios, 'pago', $titulo, $mensaje($cargo), $cargo->villa_id, 'cargo', $cargo->id);
            $anunciados++;
        }

        return $anunciados;
    }

    private function nombreLargo(Cargo $cargo): string
    {
        return $cargo->tipo === Cargo::CUOTA_ESPECIAL ? "cuota especial «{$cargo->nombre()}»" : "alícuota de {$cargo->nombre()}";
    }

    private function fecha(Cargo $cargo): string
    {
        return $cargo->vence_en->copy()->setTimezone(Alicuotas::ZONA)->format('d/m/Y');
    }

    /** Accounts that use the app: an active villa link, not deactivated, no panel role. @return array<int, int> */
    private function residentes(): array
    {
        return DB::table('users')->whereNull('deactivated_at')
            ->whereIn('id', DB::table('villa_ownerships')->whereNull('ended_at')->select('user_id'))
            ->whereNotIn('id', DB::table('user_roles')->select('user_id'))
            ->pluck('id')->all();
    }

    public function noLeidas(int $userId): int
    {
        return DB::table('notificaciones')->where('user_id', $userId)->whereNull('leida_en')->count();
    }

    /** Idempotent: the first reading time is kept. Returns false when it is not the user's. */
    public function marcarLeida(int $userId, int $id): bool
    {
        $propia = DB::table('notificaciones')->where('id', $id)->where('user_id', $userId);
        if (! $propia->exists()) {
            return false;
        }
        DB::table('notificaciones')->where('id', $id)->where('user_id', $userId)->whereNull('leida_en')->update(['leida_en' => now()]);

        return true;
    }

    public function marcarTodasLeidas(int $userId): void
    {
        DB::table('notificaciones')->where('user_id', $userId)->whereNull('leida_en')->update(['leida_en' => now()]);
    }
}
