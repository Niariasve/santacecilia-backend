<?php

use App\Http\Controllers\ResidentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('resident-registration')->group(function (): void {
    Route::post('/validate', [ResidentRegistrationController::class, 'validateInvitation'])
        ->middleware('throttle:15,1,resident-registration-validate');
    Route::post('/challenge', [ResidentRegistrationController::class, 'challenge'])
        ->middleware('throttle:5,1,resident-registration-challenge');
    Route::post('/complete', [ResidentRegistrationController::class, 'complete'])
        ->middleware('throttle:12,1,resident-registration-complete');
});
