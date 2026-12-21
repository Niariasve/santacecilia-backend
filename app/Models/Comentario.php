<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comentario extends Model
{
    public const MOTIVOS = ['ofensivo', 'spam', 'datos_personales', 'otro'];

    public const NOMBRES_MOTIVO = ['ofensivo' => 'Ofensivo', 'spam' => 'Spam', 'datos_personales' => 'Datos personales', 'otro' => 'Otro'];

    public $timestamps = false;

    protected $table = 'comentarios';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['creado_en' => 'datetime', 'oculto_en' => 'datetime', 'de_administracion' => 'boolean'];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ocultador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oculto_por');
    }

    public function publicacion(): BelongsTo
    {
        return $this->belongsTo(Publicacion::class);
    }

    public function reportes(): HasMany
    {
        return $this->hasMany(ReporteComentario::class)->orderBy('creado_en');
    }

    /** Hiding a comment also hides its replies. */
    #[Scope]
    protected function visibles(Builder $query): void
    {
        $query->whereNull('oculto_en')->whereNotExists(fn ($padre) => $padre->from('comentarios as padre')
            ->whereColumn('padre.id', 'comentarios.respuesta_a_id')->whereNotNull('padre.oculto_en'));
    }
}
