<?php

namespace App\Jobs;

use App\Services\Sms\SmsLimitException;
use App\Services\Sms\SmsSender;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSms implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(
        private readonly string $phone,
        private readonly string $message,
        private readonly int $expiresAt,
    ) {
    }

    public function handle(SmsSender $sms): void
    {
        // A code that already expired is useless and still costs money.
        if (now()->getTimestamp() >= $this->expiresAt) {
            return;
        }

        try {
            $sms->send($this->phone, $this->message);
        } catch (SmsLimitException) {
        }
    }
}
