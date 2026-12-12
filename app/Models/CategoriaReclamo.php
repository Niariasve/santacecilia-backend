<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoriaReclamo extends Model
{
    public $timestamps = false;

    protected $table = 'categorias_reclamo';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'plazo_horas' => 'integer'];
    }
}
