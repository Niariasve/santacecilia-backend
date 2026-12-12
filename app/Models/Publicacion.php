<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publicacion extends Model
{
    public const CATEGORIAS = ['aviso_oficial', 'alerta_seguridad', 'corte_servicio', 'convocatoria', 'general'];

    public const REACCIONES = ['me_gusta', 'util'];

    protected $table = 'publicaciones';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'publicar_en' => 'datetime',
            'vigente_hasta' => 'datetime',
            'evento_en' => 'datetime',
            'editada_en' => 'datetime',
            'retirada_en' => 'datetime',
            'fijada' => 'boolean',
            'comentarios_activos' => 'boolean',
            'pide_enterado' => 'boolean',
        ];
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenPublicacion::class)->orderBy('orden');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class);
    }

    /** Published, still in force and not withdrawn: what residents may see (RF-FN-05). */
    #[Scope]
    protected function visibles(Builder $query): void
    {
        $query->whereNull('retirada_en')
            ->where('publicar_en', '<=', now())
            ->where(fn (Builder $inner) => $inner->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>', now()));
    }
}
