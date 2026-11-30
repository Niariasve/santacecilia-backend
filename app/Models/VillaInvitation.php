<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VillaInvitation extends Model
{
    public $timestamps = false;

    protected $hidden = ['encrypted_code', 'code_hash', 'name', 'phone', 'email'];
}
