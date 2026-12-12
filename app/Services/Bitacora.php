<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Append-only audit trail (RF-AU-01); the database rejects updates and deletes. */
class Bitacora
{
    public function registrar(int $actorId, string $accion, string $objetoTipo, int $objetoId, ?array $anterior = null, ?array $nuevo = null): void
    {
        DB::table('bitacora')->insert([
            'actor_id' => $actorId,
            'accion' => $accion,
            'objeto_tipo' => $objetoTipo,
            'objeto_id' => $objetoId,
            'valor_anterior' => $anterior === null ? null : json_encode($anterior, JSON_UNESCAPED_UNICODE),
            'valor_nuevo' => $nuevo === null ? null : json_encode($nuevo, JSON_UNESCAPED_UNICODE),
            'creado_en' => now(),
        ]);
    }
}
