<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Villa extends Model
{
    public $timestamps = false;

    protected $fillable = ['etapa', 'manzana', 'numero'];
}
