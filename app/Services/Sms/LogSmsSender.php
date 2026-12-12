<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Development stand-in until a provider is chosen. It writes the code to the log. */
class LogSmsSender implements SmsSender
{
    public function available(): bool
    {
        return config('sms.driver') === 'log' && app()->environment('local', 'testing');
    }

    public function send(string $phone, string $message): void
    {
        abort_unless($this->available(), 503, 'El envío de SMS no está disponible.');

        Log::info('SMS', ['to' => $phone, 'message' => $message]);
    }
}
