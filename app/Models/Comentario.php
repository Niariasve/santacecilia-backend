<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comentario extends Model
{
    public const MOTIVOS = ['ofensivo', 'spam', 'datos_personales', 'otro'];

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

    /** Hiding a comment also hides its replies. */
    #[Scope]
    protected function visibles(Builder $query): void
    {
        $query->whereNull('oculto_en')->whereNotExists(fn ($padre) => $padre->from('comentarios as padre')
            ->whereColumn('padre.id', 'comentarios.respuesta_a_id')->whereNotNull('padre.oculto_en'));
    }
}
