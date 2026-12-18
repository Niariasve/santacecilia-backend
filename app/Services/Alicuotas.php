<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Villa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Monthly charge rules. Calendar days are Ecuador's; instants are stored in UTC. */
class Alicuotas
{
    public const ZONA = 'America/Guayaquil';

    public const DIAS_RECORDATORIO = 3;

    public function ajuste(string $clave): int
    {
        return (int) DB::table('configuraciones')->where('clave', $clave)->value('valor');
    }

    /** Days before the due date when the reminder goes out (RF-AL-11). The setting is optional. */
    public function diasRecordatorio(): int
    {
        return (int) (DB::table('configuraciones')->where('clave', 'dias_recordatorio')->value('valor') ?? self::DIAS_RECORDATORIO);
    }

    public function valorDe(int $villaId): int
    {
        return (int) (DB::table('valores_villa')->where('villa_id', $villaId)->value('valor') ?? $this->ajuste('alicuota_valor'));
    }

    /** @return array{periodo: string, generado_en: Carbon, vence_en: Carbon} */
    public function fechas(Carbon $mes): array
    {
        $inicio = Carbon::create($mes->year, $mes->month, 1, 0, 0, 0, self::ZONA);

        return [
            'periodo' => $inicio->toDateString(),
            'generado_en' => $inicio->copy()->day($this->ajuste('dia_generacion'))->utc(),
            'vence_en' => $inicio->copy()->day($this->ajuste('dia_vencimiento'))->endOfDay()->utc(),
        ];
    }

    /** Creates this month's charge for every villa once the generation day arrives, and marks overdue ones. */
    public function generar(): int
    {
        $hoy = now(self::ZONA);
        $creados = 0;
        if ($hoy->day >= $this->ajuste('dia_generacion')) {
            $fechas = $this->fechas($hoy);
            $general = $this->ajuste('alicuota_valor');
            $propios = DB::table('valores_villa')->pluck('valor', 'villa_id');
            foreach (Villa::query()->pluck('id') as $villaId) {
                // The unique index makes repeated or simultaneous runs harmless.
                $creados += DB::table('cargos')->insertOrIgnore([
                    'villa_id' => $villaId, 'tipo' => Cargo::ALICUOTA, 'valor' => $propios[$villaId] ?? $general,
                    'estado' => Cargo::PENDIENTE, ...$fechas,
                ]);
            }
        }
        Cargo::query()->where('estado', Cargo::PENDIENTE)->where('vence_en', '<', now())->update(['estado' => Cargo::VENCIDA]);

        return $creados;
    }
}
