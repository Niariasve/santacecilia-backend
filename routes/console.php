<?php

use Illuminate\Foundation\Inspiring;
use App\Services\Alicuotas;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('alicuotas:generar', function (Alicuotas $alicuotas) {
    $this->info("Cargos creados: {$alicuotas->generar()}");
})->purpose('Generate the monthly charges and mark overdue ones');

// Hourly so a missed run or a new setting is picked up the same day.
Schedule::command('alicuotas:generar')->hourly()->withoutOverlapping();
