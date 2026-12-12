<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\RateLimiter;

/** Caps what each number can receive, whichever provider is behind it. */
class DailyLimitedSmsSender implements SmsSender
{
    public function __construct(private readonly SmsSender $provider)
    {
    }

    public function available(): bool
    {
        return $this->provider->available();
    }

    public function send(string $phone, string $message): void
    {
        $key = 'sms:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, (int) config('sms.daily_limit'))) {
            throw new SmsLimitException();
        }

        $this->provider->send($phone, $message);
        RateLimiter::hit($key, 86400);
    }
}
