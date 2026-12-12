<?php

namespace App\Services;

use App\Models\FotoReclamo;
use App\Models\Reclamo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** What the resident sees of a claim: no staff names, priority or rating note. */
class VistaReclamo
{
    private const LINK_MINUTES = 5;

    public function resumen(Reclamo $reclamo): array
    {
        $seguimiento = DB::table('eventos_reclamo')->where('reclamo_id', $reclamo->id)->orderBy('id')->get()
            ->map(fn (object $evento): array => [
                'estado' => $evento->estado,
                'fecha' => Carbon::parse($evento->creado_en)->toIso8601String(),
                'detalle' => $evento->detalle,
            ])->all();
        $pausado = $reclamo->pausado_en !== null;

        return [
            'numero' => $reclamo->id,
            'villa' => $reclamo->villa->only(['id', 'stage', 'block', 'number']),
            'categoria' => $reclamo->categoria->only(['id', 'nombre', 'descripcion', 'clave', 'plazo_horas']),
            'asunto' => $reclamo->asunto,
            'descripcion' => $reclamo->descripcion,
            'en_area_comun' => $reclamo->en_area_comun,
            'referencia' => $reclamo->referencia,
            'estado' => $reclamo->estado,
            'creado_en' => $reclamo->creado_en->toIso8601String(),
            'plazo_horas' => $reclamo->plazo_horas,
            'vence_en' => $reclamo->esFinal() || $pausado ? null : $reclamo->vence_en->toIso8601String(),
            'en_pausa' => $pausado,
            'fotos' => $reclamo->fotos->map(fn (FotoReclamo $foto): string => $this->enlace($foto->ruta))->all(),
            'seguimiento' => $seguimiento,
            'respuesta' => $reclamo->respuesta,
            'foto_evidencia' => $reclamo->ruta_evidencia === null ? null : $this->enlace($reclamo->ruta_evidencia),
            'calificacion' => $reclamo->calificacion,
        ];
    }

    public function detalle(Reclamo $reclamo): array
    {
        return $this->resumen($reclamo) + [
            'mensajes' => DB::table('mensajes_reclamo')->where('reclamo_id', $reclamo->id)->orderBy('id')->get()
                ->map(fn (object $mensaje): array => [
                    'texto' => $mensaje->texto,
                    'fecha' => Carbon::parse($mensaje->creado_en)->toIso8601String(),
                    'de_administracion' => (bool) $mensaje->de_administracion,
                    'autor' => $mensaje->de_administracion ? 'Administración' : null,
                ])->all(),
        ];
    }

    private function enlace(string $ruta): string
    {
        return Storage::disk(Reclamo::DISK)->temporaryUrl($ruta, now()->addMinutes(self::LINK_MINUTES));
    }
}
