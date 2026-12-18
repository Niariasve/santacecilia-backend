<?php

use Illuminate\Foundation\Inspiring;
use App\Services\Alicuotas;
use App\Services\Notificaciones;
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

Artisan::command('notificaciones:publicaciones', function (Notificaciones $notificaciones) {
    $this->info("Publicaciones anunciadas: {$notificaciones->anunciarPublicaciones()}");
})->purpose('Announce the publications that became visible');

// Every minute so a scheduled publication is announced when its time comes.
Schedule::command('notificaciones:publicaciones')->everyMinute()->withoutOverlapping();

Artisan::command('notificaciones:pagos', function (Notificaciones $notificaciones) {
    $this->info("Cargos recordados: {$notificaciones->recordarPagos()}");
})->purpose('Remind owners of charges about to expire and warn about overdue ones');

// Once a day at 09:00 in Ecuador, after the hourly run has marked overdue charges.
Schedule::command('notificaciones:pagos')->timezone(Alicuotas::ZONA)->dailyAt('09:00')->withoutOverlapping();
