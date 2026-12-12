<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagenPublicacion extends Model
{
    /** Images are private: always this disk, never the configurable default. */
    public const DISK = 'local';

    public $timestamps = false;

    protected $table = 'imagenes_publicacion';

    protected $guarded = [];
}
