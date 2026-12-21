<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One report per resident; written by the API and only read here (RF-FN-14). */
class ReporteComentario extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'reportes_comentario';

    protected $primaryKey = null;

    protected function casts(): array
    {
        return ['creado_en' => 'datetime'];
    }
}
