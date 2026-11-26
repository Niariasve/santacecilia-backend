<?php

use App\Http\Controllers\PanelLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest:web')->group(function (): void {
    Route::view('/panel/login', 'panel.login')->name('login');
    Route::post('/panel/login', [PanelLoginController::class, 'start'])->middleware('throttle:6,1,panel-login');
    Route::post('/panel/login/code', [PanelLoginController::class, 'verify']);
});
