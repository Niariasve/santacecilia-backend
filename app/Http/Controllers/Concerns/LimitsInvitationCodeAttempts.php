<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait LimitsInvitationCodeAttempts
{
    // A 6-character code is guessable, so rejected codes are capped per address and overall.
    private const UNKNOWN_CODES_PER_ADDRESS_HOURLY = 20;

    private const UNKNOWN_CODES_OVERALL_DAILY = 1000;

    private function guardingCode(Request $request, \Closure $action): mixed
    {
        $limits = [
            'invitation-code:ip:'.$request->ip() => [self::UNKNOWN_CODES_PER_ADDRESS_HOURLY, 3600],
            'invitation-code:all' => [self::UNKNOWN_CODES_OVERALL_DAILY, 86400],
        ];

        foreach ($limits as $key => [$max]) {
            abort_if(RateLimiter::tooManyAttempts($key, $max), 429, 'Demasiados intentos. Vuelve a intentarlo más tarde.');
        }

        try {
            return $action();
        } catch (ValidationException $exception) {
            if (array_key_exists('code', $exception->errors())) {
                foreach ($limits as $key => [, $seconds]) {
                    RateLimiter::hit($key, $seconds);
                }
            }

            throw $exception;
        }
    }
}
