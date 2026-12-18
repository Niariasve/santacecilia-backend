<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** In-app notification center (RF-NT-01, RF-NT-04). Push delivery is a separate channel. */
class Notificaciones
{
    public const CATEGORIAS = ['reclamo', 'pago', 'factura', 'publicacion'];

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
