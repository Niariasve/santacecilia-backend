<?php

use App\Http\Controllers\PanelLoginController;
use App\Http\Controllers\PanelVillaDetailController;
use App\Http\Controllers\PanelVillaIndexController;
use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\Villa;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::middleware([ExpireIdlePanelSession::class, 'auth:web'])
    ->can('viewAny', Villa::class)
    ->prefix('panel/villas')
    ->name('panel.villas.')
    ->group(function (): void {
        Route::get('/', PanelVillaIndexController::class)->name('index');
        Route::get('/{villaId}', PanelVillaDetailController::class)->whereNumber('villaId')->name('show');
    });

Route::middleware([ExpireIdlePanelSession::class, 'guest:web'])->group(function (): void {
    Route::view('/panel/login', 'panel.login')->name('login');
    Route::post('/panel/login', [PanelLoginController::class, 'start'])->middleware('throttle:6,1,panel-login')->name('panel.login.start');
    Route::post('/panel/login/code', [PanelLoginController::class, 'verify'])->name('panel.login.verify');
});
