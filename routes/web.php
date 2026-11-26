<?php

use App\Http\Controllers\PanelLoginController;
use App\Http\Middleware\ExpireIdlePanelSession;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([ExpireIdlePanelSession::class, 'guest:web'])->group(function (): void {
    Route::view('/panel/login', 'panel.login')->name('login');
    Route::post('/panel/login', [PanelLoginController::class, 'start'])->middleware('throttle:6,1,panel-login')->name('panel.login.start');
    Route::post('/panel/login/code', [PanelLoginController::class, 'verify'])->name('panel.login.verify');
});
