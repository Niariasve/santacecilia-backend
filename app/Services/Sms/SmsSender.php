<?php

namespace App\Services\Sms;

interface SmsSender
{
    public function available(): bool;

    /** @param string $phone E.164 number */
    public function send(string $phone, string $message): void;
}
