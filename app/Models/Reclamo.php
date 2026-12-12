<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Reclamo extends Model
{
    public const NUEVO = 'Nuevo';

    public const ASIGNADO = 'Asignado';

    public const EN_PROGRESO = 'En progreso';

    public const EN_ESPERA = 'En espera';

    public const RESUELTO = 'Resuelto';

    public const RECHAZADO = 'Rechazado';

    public const ESTADOS = [self::NUEVO, self::ASIGNADO, self::EN_PROGRESO, self::EN_ESPERA, self::RESUELTO, self::RECHAZADO];

    public const FINALES = [self::RESUELTO, self::RECHAZADO];

    public const PRIORIDADES = ['baja', 'media', 'alta', 'urgente'];

    /** Photos and evidence are private: always this disk. */
    public const DISK = 'local';

    public $timestamps = false;

    protected $table = 'reclamos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'en_area_comun' => 'boolean',
            'vence_en' => 'datetime',
            'pausado_en' => 'datetime',
            'creado_en' => 'datetime',
        ];
    }

    public function esFinal(): bool
    {
        return in_array($this->estado, self::FINALES, true);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaReclamo::class, 'categoria_id');
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoReclamo::class)->orderBy('orden');
    }

    /** Timeline entry for the current state (RF-TK-18). */
    public function registrarEvento(int $actorId, ?string $detalle = null): void
    {
        DB::table('eventos_reclamo')->insert([
            'reclamo_id' => $this->id, 'estado' => $this->estado, 'detalle' => $detalle,
            'actor_id' => $actorId, 'creado_en' => now(),
        ]);
    }
}
