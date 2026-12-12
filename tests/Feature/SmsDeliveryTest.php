<?php

namespace Tests\Feature;

use App\Jobs\SendSms;
use App\Services\ResidentPhone;
use App\Services\Sms\DailyLimitedSmsSender;
use App\Services\Sms\SmsDeliveryException;
use App\Services\Sms\SmsLimitException;
use App\Services\Sms\SmsSender;
use Tests\TestCase;

class SmsDeliveryTest extends TestCase
{
    private const PHONE = '+593990000001';

    public function test_a_phone_receives_a_limited_number_of_messages_per_day(): void
    {
        config(['sms.daily_limit' => 2]);
        $provider = $this->provider();
        $sms = new DailyLimitedSmsSender($provider);

        $sms->send(self::PHONE, 'one');
        $sms->send(self::PHONE, 'two');
        try {
            $sms->send(self::PHONE, 'three');
            $this->fail('The daily limit was not applied.');
        } catch (SmsLimitException) {
        }
        $sms->send('+593990000002', 'other phone');
        $this->travel(1)->days();
        $sms->send(self::PHONE, 'next day');

        $this->assertSame(['one', 'two', 'other phone', 'next day'], $provider->sent);
    }

    public function test_a_failed_delivery_does_not_use_the_daily_limit(): void
    {
        config(['sms.daily_limit' => 1]);
        $provider = $this->provider(failures: 1);
        $sms = new DailyLimitedSmsSender($provider);

        try {
            $sms->send(self::PHONE, 'lost');
            $this->fail('The delivery failure was swallowed.');
        } catch (SmsDeliveryException) {
        }
        $sms->send(self::PHONE, 'retry');

        $this->assertSame(['retry'], $provider->sent);
    }

    public function test_an_expired_queued_message_is_not_sent(): void
    {
        $provider = $this->provider();
        $job = new SendSms(self::PHONE, 'code', now()->addMinutes(5)->getTimestamp());

        $this->travel(6)->minutes();
        $job->handle($provider);

        $this->assertSame([], $provider->sent);
        $this->assertSame(3, $job->tries);
    }

    public function test_only_ecuadorian_mobiles_can_receive_sms(): void
    {
        $this->assertTrue(ResidentPhone::isEcuadorianMobile(self::PHONE));
        $this->assertFalse(ResidentPhone::isEcuadorianMobile('+59342000000'));
        $this->assertFalse(ResidentPhone::isEcuadorianMobile('+12025550100'));
    }

    private function provider(int $failures = 0): SmsSender
    {
        return new class ($failures) implements SmsSender {
            /** @var list<string> */
            public array $sent = [];

            public function __construct(private int $failures)
            {
            }

            public function available(): bool
            {
                return true;
            }

            public function send(string $phone, string $message): void
            {
                if ($this->failures-- > 0) {
                    throw new SmsDeliveryException();
                }
                $this->sent[] = $message;
            }
        };
    }
}
