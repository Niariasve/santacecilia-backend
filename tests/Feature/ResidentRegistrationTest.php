<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use App\Notifications\ResidentRegistrationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResidentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const INVITE_CODE = 'SC4K2P';

    private const BASE = '/api/resident-registration';

    private const V1 = '/api/v1/resident-registration';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'resident_registration.terms' => ['version' => 'test-terms', 'url' => 'https://example.test/terms'],
            'resident_registration.privacy' => ['version' => 'test-privacy', 'url' => 'https://example.test/privacy'],
        ]);
        Notification::fake();
    }

    public function test_invalid_expired_and_used_codes_say_what_to_do(): void
    {
        $this->invite();
        $this->postJson(self::BASE.'/validate', ['code' => 'ZZZZZZ'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Este código no es válido. Revisa que esté bien escrito o pide uno nuevo a la administración.');
        $this->postJson(self::BASE.'/validate', ['code' => self::INVITE_CODE])
            ->assertOk()->assertJsonPath('terms.version', 'test-terms');
        DB::table('villa_invitations')->update(['expires_at' => now()]);
        $this->postJson(self::BASE.'/validate', ['code' => self::INVITE_CODE])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Este código venció. Pide a la administración que te envíe uno nuevo.');
        DB::table('villa_invitations')->update(['expires_at' => now()->addDay(), 'consumed_at' => now()]);
        $this->postJson(self::BASE.'/validate', ['code' => self::INVITE_CODE])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Este código ya se usó. Si no asociaste esa villa, comunícate con la administración.');
        Notification::assertNothingSent();
    }

    public static function registrationRoutes(): array
    {
        return [
            'legacy' => [self::BASE, self::BASE, self::BASE],
            'v1' => [self::V1, self::V1, self::V1],
            'interchangeable' => [self::BASE, self::V1, self::BASE],
        ];
    }

    #[DataProvider('registrationRoutes')]
    public function test_only_completed_registration_consumes_the_invitation_and_creates_the_link(string $validateBase, string $challengeBase, string $completeBase): void
    {
        $villa = $this->invite();
        $this->postJson($validateBase.'/validate', ['code' => self::INVITE_CODE])
            ->assertOk()->assertExactJson([
                ...config('resident_registration'),
                'existing_account' => false,
                'invitation' => [
                    'name' => 'Example Resident',
                    'phone' => '0012345678',
                    'email' => 'resident@example.test',
                    'villa' => ['stage' => '01', 'block' => '01', 'number' => '1'],
                ],
            ]);
        $challenge = $this->postJson($challengeBase.'/challenge', ['code' => self::INVITE_CODE])
            ->assertCreated()->json('challenge_id');
        $notice = Notification::sent(
            new AnonymousNotifiable(),
            ResidentRegistrationCode::class,
            fn ($notice, $channels, $recipient) => $recipient->routes['mail'] === 'resident@example.test'
        )->sole();
        $this->assertDatabaseMissing('users', ['email' => 'resident@example.test']);
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $input = $this->registrationInput($challenge, $notice->code);

        $this->postJson($completeBase.'/complete', [...$input, 'accept_terms' => false])->assertUnprocessable();
        $this->postJson($completeBase.'/complete', [...$input, 'accept_privacy' => false])->assertUnprocessable();
        $this->postJson($completeBase.'/complete', [...$input, 'privacy_version' => 'old'])->assertUnprocessable();
        $this->postJson($completeBase.'/complete', [...$input, 'otp' => $notice->code === '000000' ? '000001' : '000000'])
            ->assertUnprocessable()->assertJsonValidationErrors('otp');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseCount('villa_ownerships', 0);
        $this->assertDatabaseCount('user_legal_acceptances', 0);
        $this->assertDatabaseHas('resident_registration_challenges', ['id' => $challenge, 'failed_attempts' => 1]);

        $this->postJson($completeBase.'/complete', $input)->assertCreated()->assertExactJson(['message' => '¡Tu cuenta está lista!']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $user = User::query()->where('email', 'resident@example.test')->sole();
        $this->assertTrue(Hash::check('example123', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('1710034065', $user->cedula);
        $this->assertArrayNotHasKey('cedula', $user->toArray());
        $this->assertSame('099 000 0001', $user->phone);
        $this->assertSame('+593990000001', $user->phone_normalized);
        $this->assertDatabaseHas('villa_ownerships', ['villa_id' => $villa->id, 'user_id' => $user->id, 'ended_at' => null]);
        $this->assertDatabaseHas('user_legal_acceptances', ['user_id' => $user->id, 'terms_version' => 'test-terms', 'privacy_version' => 'test-privacy']);
        $this->assertDatabaseMissing('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseMissing('resident_registration_challenges', ['id' => $challenge]);
        $this->postJson($completeBase.'/complete', $input)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertDatabaseCount('villa_ownerships', 1);
    }

    public static function registrationThrottles(): array
    {
        return ['validate' => ['validate', 15], 'challenge' => ['challenge', 5], 'complete' => ['complete', 12]];
    }

    #[DataProvider('registrationThrottles')]
    public function test_legacy_and_versioned_routes_share_the_throttle(string $operation, int $limit): void
    {
        for ($request = 0; $request < $limit; $request++) {
            $this->postJson(self::BASE.'/'.$operation, ['code' => 'INVALID'])->assertUnprocessable();
        }

        $this->postJson(self::V1.'/'.$operation, ['code' => 'INVALID'])->assertTooManyRequests();
        $this->postJson(self::BASE.'/'.$operation, ['code' => 'INVALID'])->assertTooManyRequests();
        Notification::assertNothingSent();
    }

    public function test_an_address_is_blocked_after_twenty_unknown_codes(): void
    {
        $this->invite();

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $this->postJson(self::BASE.'/validate', ['code' => 'ZZZZZZ'])->assertUnprocessable();
        }
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(self::BASE.'/challenge', ['code' => 'ZZZZZZ'])->assertUnprocessable();
        }

        $this->travel(61)->seconds();
        $this->postJson(self::V1.'/validate', ['code' => self::INVITE_CODE])->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->postJson(self::V1.'/validate', ['code' => self::INVITE_CODE])->assertOk();
    }

    public function test_unknown_codes_from_many_addresses_share_a_daily_limit(): void
    {
        $this->invite();

        for ($attempt = 0; $attempt < 1000; $attempt++) {
            RateLimiter::hit('invitation-code:all', 86400);
        }

        $this->postJson(self::BASE.'/validate', ['code' => self::INVITE_CODE])->assertTooManyRequests();
        $this->travel(1)->days();
        DB::table('villa_invitations')->update(['expires_at' => now()->addDay()]);
        $this->postJson(self::BASE.'/validate', ['code' => self::INVITE_CODE])->assertOk();
    }

    public function test_registration_is_unavailable_without_published_legal_documents(): void
    {
        $villa = $this->invite();
        config(['resident_registration.privacy.url' => null]);
        $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])->assertServiceUnavailable();
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        Notification::assertNothingSent();
    }

    public function test_a_registration_conflict_rolls_back_without_using_the_invitation(): void
    {
        $villa = $this->invite();
        User::factory()->create(['email' => 'resident@example.test', 'email_verified_at' => null]);
        $challenge = $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])->assertCreated()->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentRegistrationCode::class)->sole()->code;

        $this->postJson(self::BASE.'/complete', $this->registrationInput($challenge, $otp))
            ->assertUnprocessable()->assertJsonValidationErrors('registration');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseHas('resident_registration_challenges', ['id' => $challenge]);
        $this->assertDatabaseCount('villa_ownerships', 0);
        $this->assertDatabaseCount('user_legal_acceptances', 0);
    }

    public static function invalidCedulas(): array
    {
        return [
            'missing' => [null],
            'short' => ['171003406'],
            'letters' => ['17100340AB'],
            'unknown province' => ['2510034065'],
            'third digit' => ['1760034065'],
            'check digit' => ['1710034064'],
        ];
    }

    #[DataProvider('invalidCedulas')]
    public function test_an_invalid_cedula_is_rejected_without_using_the_invitation(?string $cedula): void
    {
        $villa = $this->invite();

        $this->postJson(self::V1.'/complete', [...$this->registrationInput((string) Str::uuid(), '000000'), 'cedula' => $cedula])
            ->assertUnprocessable()->assertJsonValidationErrors('cedula');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
    }

    public function test_a_cedula_belongs_to_one_account(): void
    {
        DB::table('users')->where('id', User::factory()->create()->id)->update(['cedula' => '1710034065']);
        $villa = $this->invite();
        $challenge = $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])->assertCreated()->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentRegistrationCode::class)->sole()->code;

        $this->postJson(self::BASE.'/complete', $this->registrationInput($challenge, $otp))
            ->assertUnprocessable()->assertJsonValidationErrors('registration');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseMissing('users', ['email' => 'resident@example.test']);
    }

    public function test_registration_with_a_device_name_returns_a_signed_in_session(): void
    {
        $this->invite();
        $challenge = $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])->assertCreated()->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentRegistrationCode::class)->sole()->code;

        $response = $this->postJson(self::V1.'/complete', [...$this->registrationInput($challenge, $otp), 'device_name' => 'Test phone'])
            ->assertCreated()->assertJsonPath('token_type', 'Bearer');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Test phone']);
        $this->withToken($response->json('token'))->getJson('/api/v1/me')
            ->assertOk()->assertJsonPath('data.email', 'resident@example.test');
    }

    public function test_duplicate_resident_phone_returns_validation_and_preserves_the_invitation(): void
    {
        $owner = User::factory()->create();
        DB::table('users')->where('id', $owner->id)->update(['phone_normalized' => '+593990000001']);
        $villa = $this->invite();
        $challenge = $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])
            ->assertCreated()->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentRegistrationCode::class)->sole()->code;

        $this->postJson(self::V1.'/complete', $this->registrationInput($challenge, $otp))
            ->assertUnprocessable()->assertJsonValidationErrors('registration');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseMissing('users', ['email' => 'resident@example.test']);
    }

    public function test_a_challenge_cannot_cross_invitations_or_be_used_after_five_wrong_attempts(): void
    {
        $first = $this->invite();
        $otherCode = 'MZ4V12';
        $second = $this->invite($otherCode, 'second@example.test');
        $challenge = $this->postJson(self::BASE.'/challenge', ['code' => self::INVITE_CODE])->assertCreated()->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentRegistrationCode::class)->sole()->code;
        $input = $this->registrationInput($challenge, $otp);

        $this->postJson(self::BASE.'/complete', [...$input, 'code' => $otherCode])
            ->assertUnprocessable()->assertJsonValidationErrors('otp');
        $this->assertDatabaseHas('resident_registration_challenges', ['id' => $challenge, 'failed_attempts' => 0]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(self::BASE.'/complete', [...$input, 'otp' => $otp === '000000' ? '000001' : '000000'])
                ->assertUnprocessable()->assertJsonValidationErrors('otp');
        }

        $this->postJson(self::BASE.'/complete', $input)->assertUnprocessable()->assertJsonValidationErrors('otp');
        $this->assertDatabaseHas('resident_registration_challenges', ['id' => $challenge, 'failed_attempts' => 5]);
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $first->id, 'consumed_at' => null]);
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $second->id, 'consumed_at' => null]);
        $this->assertDatabaseMissing('users', ['email' => 'resident@example.test']);
    }

    private function registrationInput(string $challenge, string $otp): array
    {
        return [
            'code' => self::INVITE_CODE, 'challenge_id' => $challenge, 'otp' => $otp,
            'name' => 'Example Resident', 'cedula' => '1710034065', 'phone' => '099 000 0001', 'password' => 'example123',
            'accept_terms' => true, 'accept_privacy' => true,
            'terms_version' => 'test-terms', 'privacy_version' => 'test-privacy',
        ];
    }

    private function invite(string $code = self::INVITE_CODE, string $email = 'resident@example.test'): Villa
    {
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => (string) (Villa::query()->count() + 1)]);
        DB::table('villa_invitations')->insert([
            'villa_id' => $villa->id, 'created_by' => User::factory()->create()->id, 'name' => 'Example Resident',
            'email' => $email, 'phone' => '0012345678', 'encrypted_code' => 'unused-in-registration',
            'code_hash' => hash('sha256', $code), 'created_at' => now(), 'expires_at' => now()->addDay(),
        ]);

        return $villa;
    }
}
