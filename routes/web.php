<?php

use App\Http\Controllers\PanelComentarioController;
use App\Http\Controllers\PanelLoginController;
use App\Http\Controllers\PanelReclamoController;
use App\Http\Controllers\PanelSessionController;
use App\Http\Controllers\PanelVillaDetailController;
use App\Http\Controllers\PanelVillaIndexController;
use App\Http\Controllers\PanelVillaInvitationController;
use App\Http\Controllers\PanelVillaCreateController;
use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\Villa;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::middleware([ExpireIdlePanelSession::class, 'auth:web'])->group(function (): void {
    Route::get('/panel', [PanelSessionController::class, 'home'])->can('has-panel-role')->name('panel.home');
    Route::post('/panel/logout', [PanelSessionController::class, 'logout'])->name('panel.logout');
});

Route::middleware([ExpireIdlePanelSession::class, 'auth:web'])
    ->prefix('panel/villas')
    ->name('panel.villas.')
    ->group(function (): void {
        Route::get('/', PanelVillaIndexController::class)->can('viewAny', Villa::class)->name('index');
        Route::get('/create', [PanelVillaCreateController::class, 'create'])->can('create', Villa::class)->name('create');
        Route::post('/', [PanelVillaCreateController::class, 'store'])->can('create', Villa::class)->name('store');
        Route::get('/{villaId}', PanelVillaDetailController::class)->whereNumber('villaId')->can('viewAny', Villa::class)->name('show');
        Route::get('/{villaId}/invitations/create', [PanelVillaInvitationController::class, 'create'])
            ->whereNumber('villaId')->can('inviteOwner', Villa::class)->name('invitations.create');
        Route::post('/{villaId}/invitations', [PanelVillaInvitationController::class, 'store'])
            ->whereNumber('villaId')->can('inviteOwner', Villa::class)->name('invitations.store');
        Route::post('/{villaId}/invitations/resend', [PanelVillaInvitationController::class, 'resend'])
            ->whereNumber('villaId')->can('inviteOwner', Villa::class)->name('invitations.resend');
    });

Route::middleware([ExpireIdlePanelSession::class, 'auth:web', 'can:manage-claims'])
    ->prefix('panel/reclamos')
    ->name('panel.reclamos.')
    ->group(function (): void {
        Route::get('/', [PanelReclamoController::class, 'index'])->name('index');
        Route::get('/{reclamo}', [PanelReclamoController::class, 'show'])->whereNumber('reclamo')->name('show');
        Route::post('/{reclamo}/priority', [PanelReclamoController::class, 'priority'])->whereNumber('reclamo')->name('priority');
    });

Route::middleware([ExpireIdlePanelSession::class, 'auth:web', 'can:moderate-comments'])
    ->prefix('panel/comentarios')
    ->name('panel.comentarios.')
    ->group(function (): void {
        Route::get('/', [PanelComentarioController::class, 'index'])->name('index');
        Route::post('/{comentario}/hide', [PanelComentarioController::class, 'hide'])->whereNumber('comentario')->name('hide');
    });

Route::middleware([ExpireIdlePanelSession::class, 'guest:web'])->group(function (): void {
    Route::view('/panel/login', 'panel.login')->name('login');
    Route::post('/panel/login', [PanelLoginController::class, 'start'])->middleware('throttle:6,1,panel-login')->name('panel.login.start');
    Route::post('/panel/login/code', [PanelLoginController::class, 'verify'])->name('panel.login.verify');
});
