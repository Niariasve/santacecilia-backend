<?php

use App\Http\Controllers\ResidentLoginController;
use App\Http\Controllers\ResidentMobileController;
use App\Http\Controllers\ResidentNotificacionController;
use App\Http\Controllers\ResidentPagoController;
use App\Http\Controllers\ResidentPasswordResetController;
use App\Http\Controllers\ResidentPrivacidadController;
use App\Http\Controllers\ResidentProfileController;
use App\Http\Controllers\ResidentPublicacionController;
use App\Http\Controllers\ResidentReclamoController;
use App\Http\Controllers\ResidentRegistrationController;
use App\Http\Middleware\EnsureResidentMobileAccess;
use Illuminate\Support\Facades\Route;

$registrationRoutes = static function (): void {
    Route::post('/validate', [ResidentRegistrationController::class, 'validateInvitation'])
        ->middleware('throttle:15,1,resident-registration-validate');
    Route::post('/challenge', [ResidentRegistrationController::class, 'challenge'])
        ->middleware('throttle:5,1,resident-registration-challenge');
    Route::post('/complete', [ResidentRegistrationController::class, 'complete'])
        ->middleware('throttle:12,1,resident-registration-complete');
};

Route::prefix('resident-registration')->group($registrationRoutes);

Route::prefix('v1')->group(function () use ($registrationRoutes): void {
    Route::prefix('resident-registration')->group($registrationRoutes);
    Route::post('/auth/login', ResidentLoginController::class)->middleware('throttle:10,1,resident-login');
    Route::post('/auth/password-recovery/challenge', [ResidentPasswordResetController::class, 'challenge'])
        ->middleware('throttle:5,1,resident-password-challenge');
    Route::post('/auth/password-recovery/reset', [ResidentPasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1,resident-password-reset');

    Route::middleware(['auth:sanctum', EnsureResidentMobileAccess::class])->group(function (): void {
        Route::get('/me', [ResidentProfileController::class, 'show']);
        Route::patch('/me', [ResidentProfileController::class, 'update'])->middleware('throttle:20,1,resident-profile');
        Route::delete('/me', [ResidentPrivacidadController::class, 'destroyAccount'])->middleware('throttle:10,1,resident-account-deletion');
        Route::post('/me/contact-changes', [ResidentProfileController::class, 'requestContactChange'])
            ->middleware('throttle:5,1,resident-contact-challenge');
        Route::post('/me/contact-changes/{challenge}/verify', [ResidentProfileController::class, 'verifyContactChange'])
            ->whereUuid('challenge')->middleware('throttle:10,1,resident-contact-verify');
        Route::post('/me/photo', [ResidentProfileController::class, 'storePhoto'])->middleware('throttle:10,1,resident-photo');
        Route::delete('/me/photo', [ResidentProfileController::class, 'destroyPhoto']);
        Route::post('/me/data-requests', [ResidentPrivacidadController::class, 'request'])->middleware('throttle:5,1,resident-data-request');
        Route::get('/me/data-export', [ResidentPrivacidadController::class, 'export'])->middleware('throttle:5,1,resident-data-export');
        Route::get('/villas', [ResidentMobileController::class, 'villas']);
        Route::post('/villas', [ResidentMobileController::class, 'associateVilla'])
            ->middleware('throttle:10,1,resident-villa-association');
        Route::get('/publicaciones', [ResidentPublicacionController::class, 'index']);
        Route::get('/publicaciones/{publicacion}', [ResidentPublicacionController::class, 'show'])->where('publicacion', '[0-9]{1,18}');
        Route::put('/publicaciones/{publicacion}/reaccion', [ResidentPublicacionController::class, 'react'])
            ->where('publicacion', '[0-9]{1,18}')->middleware('throttle:60,1,resident-reaction');
        Route::delete('/publicaciones/{publicacion}/reaccion', [ResidentPublicacionController::class, 'unreact'])
            ->where('publicacion', '[0-9]{1,18}')->middleware('throttle:60,1,resident-reaction');
        Route::post('/publicaciones/{publicacion}/enterado', [ResidentPublicacionController::class, 'acknowledge'])
            ->where('publicacion', '[0-9]{1,18}')->middleware('throttle:30,1,resident-acknowledgement');
        Route::post('/publicaciones/{publicacion}/comentarios', [ResidentPublicacionController::class, 'comment'])
            ->where('publicacion', '[0-9]{1,18}')->middleware('throttle:10,1,resident-comment');
        Route::post('/comentarios/{comentario}/reportes', [ResidentPublicacionController::class, 'report'])
            ->where('comentario', '[0-9]{1,18}')->middleware('throttle:10,1,resident-report');
        Route::get('/categorias-reclamo', [ResidentReclamoController::class, 'options']);
        Route::get('/reclamos', [ResidentReclamoController::class, 'index']);
        Route::post('/reclamos', [ResidentReclamoController::class, 'store'])->middleware('throttle:10,1,resident-claim');
        Route::get('/reclamos/{reclamo}', [ResidentReclamoController::class, 'show'])->where('reclamo', '[0-9]{1,18}');
        Route::post('/reclamos/{reclamo}/mensajes', [ResidentReclamoController::class, 'message'])
            ->where('reclamo', '[0-9]{1,18}')->middleware('throttle:10,1,resident-claim-message');
        Route::post('/reclamos/{reclamo}/calificacion', [ResidentReclamoController::class, 'rate'])
            ->where('reclamo', '[0-9]{1,18}')->middleware('throttle:10,1,resident-claim-rating');
        Route::get('/villas/{villa}/estado-cuenta', [ResidentPagoController::class, 'account'])->where('villa', '[0-9]{1,18}');
        Route::get('/cuentas-bancarias', [ResidentPagoController::class, 'bankAccounts']);
        Route::post('/pagos', [ResidentPagoController::class, 'store'])->middleware('throttle:10,1,resident-payment');
        Route::get('/pagos/{pago}', [ResidentPagoController::class, 'show'])->where('pago', '[0-9]{1,18}');
        Route::get('/cargos/{cargo}/factura', [ResidentPagoController::class, 'invoice'])->where('cargo', '[0-9]{1,18}');
        Route::get('/notificaciones', [ResidentNotificacionController::class, 'index']);
        Route::post('/notificaciones/leidas', [ResidentNotificacionController::class, 'readAll'])
            ->middleware('throttle:30,1,resident-notification-read');
        Route::post('/notificaciones/{notificacion}/leida', [ResidentNotificacionController::class, 'read'])
            ->where('notificacion', '[0-9]{1,18}')->middleware('throttle:60,1,resident-notification-read');
        Route::post('/auth/logout', [ResidentMobileController::class, 'logout']);
    });
});
