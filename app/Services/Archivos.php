<?php

namespace App\Services;

use App\Models\Pago;
use Illuminate\Support\Facades\Storage;

class Archivos
{
    /** Temporary link to a private payment or invoice file. Call only after authorizing. */
    public static function enlace(string $ruta): string
    {
        return Storage::disk(Pago::DISK)->temporaryUrl($ruta, now()->addMinutes(5));
    }
}
