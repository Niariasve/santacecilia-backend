<?php

namespace App\Services\Sms;

class UnconfiguredSmsSender implements SmsSender
{
    public function available(): bool
    {
        return false;
    }

    public function send(string $phone, string $message): void
    {
        throw new SmsDeliveryException();
    }
}
