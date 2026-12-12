<?php

namespace App\Services;

use App\Models\Comentario;
use App\Models\ImagenPublicacion;
use App\Models\Publicacion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** What one resident sees of a publication. Personal data of others is reduced to a short name. */
class VistaPublicacion
{
    private const IMAGE_LINK_MINUTES = 5;

    /** @param Collection<int, Publicacion> $publicaciones */
    public function lista(Collection $publicaciones, User $residente): array
    {
        $ids = $publicaciones->modelKeys();
        $publicaciones->load('imagenes');

        $reacciones = DB::table('reacciones')->whereIn('publicacion_id', $ids)
            ->groupBy('publicacion_id', 'tipo')->selectRaw('publicacion_id, tipo, count(*) as total')->get()->groupBy('publicacion_id');
        $propias = DB::table('reacciones')->whereIn('publicacion_id', $ids)->where('user_id', $residente->id)->pluck('tipo', 'publicacion_id');
        $enterados = DB::table('enterados')->whereIn('publicacion_id', $ids)->where('user_id', $residente->id)->pluck('confirmado_en', 'publicacion_id');
        $comentarios = $this->comentariosVisibles($ids)->groupBy('publicacion_id')->selectRaw('publicacion_id, count(*) as total')->pluck('total', 'publicacion_id');
        $villas = DB::table('enterados')
            ->join('villa_ownerships', fn ($join) => $join->on('villa_ownerships.user_id', '=', 'enterados.user_id')->whereNull('villa_ownerships.ended_at'))
            ->whereIn('publicacion_id', $ids)->groupBy('publicacion_id')
            ->selectRaw('publicacion_id, count(distinct villa_id) as total')->pluck('total', 'publicacion_id');
        $totalVillas = DB::table('villa_ownerships')->whereNull('ended_at')->distinct()->count('villa_id');

        return $publicaciones->map(function (Publicacion $p) use ($reacciones, $propias, $enterados, $comentarios, $villas, $totalVillas): array {
            $cuentas = ($reacciones[$p->id] ?? collect())->pluck('total', 'tipo');

            return [
                'id' => $p->id,
                'categoria' => $p->categoria,
                'titulo' => $p->titulo,
                'texto' => $p->texto,
                'publicada_en' => $p->publicar_en->toIso8601String(),
                'editada' => $p->editada_en !== null,
                'fijada' => $p->fijada,
                'imagenes' => $p->imagenes->map(fn (ImagenPublicacion $imagen): string => Storage::disk(ImagenPublicacion::DISK)
                    ->temporaryUrl($imagen->ruta, now()->addMinutes(self::IMAGE_LINK_MINUTES)))->all(),
                'evento' => $p->evento_en === null ? null : ['fecha' => $p->evento_en->toIso8601String(), 'lugar' => $p->evento_lugar],
                'comentarios_activos' => $p->comentarios_activos,
                'pide_enterado' => $p->pide_enterado,
                'confirmado_en' => isset($enterados[$p->id]) ? \Illuminate\Support\Carbon::parse($enterados[$p->id])->toIso8601String() : null,
                'villas_confirmadas' => $p->pide_enterado ? (int) ($villas[$p->id] ?? 0) : 0,
                'total_villas' => $p->pide_enterado ? $totalVillas : 0,
                'reacciones' => collect(Publicacion::REACCIONES)->mapWithKeys(fn (string $tipo): array => [$tipo => (int) ($cuentas[$tipo] ?? 0)])->all(),
                'mi_reaccion' => $propias[$p->id] ?? null,
                'cantidad_comentarios' => (int) ($comentarios[$p->id] ?? 0),
            ];
        })->values()->all();
    }

    public function detalle(Publicacion $publicacion, User $residente): array
    {
        $porPadre = $this->comentariosVisibles([$publicacion->id])->with('autor')->orderBy('creado_en')->orderBy('id')->get()
            ->groupBy(fn (Comentario $c): int => $c->respuesta_a_id ?? 0);
        $vista = fn (Comentario $c): array => [
            'id' => $c->id,
            'autor' => $c->de_administracion ? 'Administración' : self::nombreCorto($c->autor->name),
            'texto' => $c->texto,
            'fecha' => $c->creado_en->toIso8601String(),
            'de_administracion' => $c->de_administracion,
            'propio' => $c->user_id === $residente->id,
        ];

        return $this->lista($publicacion->newCollection([$publicacion]), $residente)[0] + [
            'comentarios' => ($porPadre[0] ?? collect())->map(fn (Comentario $c): array => $vista($c) + [
                'respuestas' => ($porPadre[$c->id] ?? collect())->map($vista)->values()->all(),
            ])->values()->all(),
        ];
    }

    /**
     * «Andrea P.». With three or more words the paternal surname is assumed to be
     * the second (of three) or third (of four), the Ecuadorian order.
     */
    public static function nombreCorto(string $nombre): string
    {
        $partes = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY);
        $apellido = match (true) {
            count($partes) < 2 => null,
            count($partes) < 4 => $partes[1],
            default => $partes[2],
        };

        return $apellido === null ? $partes[0] : $partes[0].' '.mb_strtoupper(mb_substr($apellido, 0, 1)).'.';
    }

    /** Hiding a comment also hides its replies. */
    private function comentariosVisibles(array $publicaciones): \Illuminate\Database\Eloquent\Builder
    {
        return Comentario::query()->whereIn('publicacion_id', $publicaciones)->whereNull('oculto_en')
            ->whereNotExists(fn ($padre) => $padre->from('comentarios as padre')
                ->whereColumn('padre.id', 'comentarios.respuesta_a_id')->whereNotNull('padre.oculto_en'));
    }
}
