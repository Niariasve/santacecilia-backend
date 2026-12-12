<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    public $timestamps = false;

    protected $table = 'facturas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['fecha_emision' => 'date:Y-m-d', 'cargada_en' => 'datetime'];
    }
}
