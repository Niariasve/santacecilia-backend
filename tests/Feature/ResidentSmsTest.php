<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResidentSmsTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTRATION = '/api/v1/resident-registration';

    private const RECOVERY = '/api/v1/auth/password-recovery';

    private const PHONE = '+593990000001';

    private SmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'resident_registration.terms' => ['version' => 'test-terms', 'url' => 'https://example.test/terms'],
            'resident_registration.privacy' => ['version' => 'test-privacy', 'url' => 'https://example.test/privacy'],
        ]);
        Notification::fake();
        $this->sms = new class () implements SmsSender {
            /** @var list<array{string, string}> */
            public array $sent = [];

            public function available(): bool
            {
                return true;
            }

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };
        $this->app->instance(SmsSender::class, $this->sms);
    }

    public function test_a_resident_registers_with_a_code_sent_to_the_invitation_phone(): void
    {
        $this->invite();
        $challenge = $this->challenge();
        $this->assertSame(self::PHONE, $this->sms->sent[0][0]);
        Notification::assertNothingSent();
        $input = $this->input($challenge, $this->code());

        $this->postJson(self::REGISTRATION.'/complete', [...$input, 'phone' => '099 000 0002'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertDatabaseMissing('users', ['email' => 'resident@example.test']);
        $this->postJson(self::REGISTRATION.'/complete', $input)->assertCreated();

        $user = User::query()->where('email', 'resident@example.test')->sole();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email_verified_at);
        $this->postJson('/api/v1/auth/login', ['identifier' => '099 000 0001', 'password' => 'example123', 'device_name' => 'test'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_sms_needs_a_mobile_phone_on_the_invitation(): void
    {
        $this->invite('0012345678');

        $this->postJson(self::REGISTRATION.'/challenge', ['code' => 'SC4K2P', 'channel' => 'sms'])
            ->assertUnprocessable()->assertJsonValidationErrors('channel');
        $this->assertDatabaseCount('resident_registration_challenges', 0);
    }

    public function test_sms_is_unavailable_without_a_provider(): void
    {
        $this->app->forgetInstance(SmsSender::class);
        config(['sms.driver' => null]);
        $this->invite();

        $this->postJson(self::REGISTRATION.'/challenge', ['code' => 'SC4K2P', 'channel' => 'sms'])
            ->assertServiceUnavailable();
        $this->postJson(self::RECOVERY.'/challenge', ['phone' => '099 000 0001'])->assertServiceUnavailable();
        $this->assertDatabaseCount('resident_registration_challenges', 0);
    }

    public function test_only_a_verified_phone_receives_a_recovery_code(): void
    {
        $user = $this->resident(['email_verified_at' => null]);

        $this->postJson(self::RECOVERY.'/challenge', ['phone' => '099 000 0001'])->assertAccepted();
        $this->assertSame([], $this->sms->sent);
        DB::table('users')->where('id', $user->id)->update(['phone_verified_at' => now()]);
        $this->postJson(self::RECOVERY.'/challenge', ['email' => $user->email])->assertAccepted();
        Notification::assertNothingSent();

        $challenge = $this->postJson(self::RECOVERY.'/challenge', ['phone' => '099 000 0001'])
            ->assertAccepted()->json('challenge_id');
        $this->postJson(self::RECOVERY.'/reset', ['challenge_id' => $challenge, 'otp' => $this->code(), 'password' => 'new-example123'])
            ->assertNoContent();
    }

    public function test_recovery_takes_exactly_one_destination(): void
    {
        $this->postJson(self::RECOVERY.'/challenge', [])->assertUnprocessable();
        $this->postJson(self::RECOVERY.'/challenge', ['email' => 'a@example.test', 'phone' => '099 000 0001'])
            ->assertUnprocessable();
    }

    private function code(): string
    {
        preg_match('/[0-9]{6}/', $this->sms->sent[array_key_last($this->sms->sent)][1], $match);

        return $match[0];
    }

    private function challenge(): string
    {
        return $this->postJson(self::REGISTRATION.'/challenge', ['code' => 'SC4K2P', 'channel' => 'sms'])
            ->assertCreated()->json('challenge_id');
    }

    private function input(string $challenge, string $otp): array
    {
        return [
            'code' => 'SC4K2P', 'challenge_id' => $challenge, 'otp' => $otp, 'name' => 'Example Resident',
            'cedula' => '1710034065', 'phone' => '099 000 0001', 'password' => 'example123',
            'accept_terms' => true, 'accept_privacy' => true,
            'terms_version' => 'test-terms', 'privacy_version' => 'test-privacy',
        ];
    }

    private function resident(array $attributes): User
    {
        $user = User::factory()->create($attributes);
        DB::table('users')->where('id', $user->id)->update(['phone_normalized' => self::PHONE]);
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '001']);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()]);

        return $user;
    }

    private function invite(string $phone = '099 000 0001'): void
    {
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '001']);
        DB::table('villa_invitations')->insert([
            'villa_id' => $villa->id, 'created_by' => User::factory()->create()->id, 'name' => 'Example Resident',
            'email' => 'resident@example.test', 'phone' => $phone, 'encrypted_code' => 'unused',
            'code_hash' => hash('sha256', 'SC4K2P'), 'created_at' => now(), 'expires_at' => now()->addDay(),
        ]);
    }
}
