<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pago extends Model
{
    public const EN_REVISION = 'En revisión';

    public const APROBADO = 'Aprobado';

    public const RECHAZADO = 'Rechazado';

    public const TIPOS = ['transferencia', 'deposito'];

    /** Receipts and invoices are private: always this disk. */
    public const DISK = 'local';

    public $timestamps = false;

    protected $table = 'pagos';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['enviado_en' => 'datetime', 'decidido_en' => 'datetime', 'plazo_horas' => 'integer'];
    }

    public function cargos(): BelongsToMany
    {
        return $this->belongsToMany(Cargo::class, 'cargos_pago')->orderBy('generado_en')->orderBy('cargos.id');
    }
}
