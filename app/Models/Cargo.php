<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cargo extends Model
{
    public const PENDIENTE = 'Pendiente';

    public const EN_REVISION = 'En revisión';

    public const PAGADA = 'Pagada';

    public const VENCIDA = 'Vencida';

    public const POR_PAGAR = [self::PENDIENTE, self::VENCIDA];

    public const ALICUOTA = 'alicuota';

    public const CUOTA_ESPECIAL = 'cuota_especial';

    private const MESES = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
        'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    public $timestamps = false;

    protected $table = 'cargos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'periodo' => 'date:Y-m-d',
            'valor' => 'integer',
            'generado_en' => 'datetime',
            'vence_en' => 'datetime',
            'pagado_en' => 'datetime',
        ];
    }

    public function factura(): HasOne
    {
        return $this->hasOne(Factura::class);
    }

    /** A pending charge past its due date is overdue even before the daily run stores it. */
    public function estadoActual(): string
    {
        return $this->estado === self::PENDIENTE && $this->vence_en->isPast() ? self::VENCIDA : $this->estado;
    }

    public function nombre(): string
    {
        return $this->tipo === self::CUOTA_ESPECIAL
            ? (string) $this->concepto
            : self::MESES[$this->periodo->month - 1].' '.$this->periodo->year;
    }
}
