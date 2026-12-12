<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comentario extends Model
{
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
}
