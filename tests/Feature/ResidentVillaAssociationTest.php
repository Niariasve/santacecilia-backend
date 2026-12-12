<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResidentVillaAssociationTest extends TestCase
{
    use RefreshDatabase;

    private const CODE = 'MZ4V12';

    private const MISMATCH = 'Este código no coincide con un correo o teléfono verificado de tu cuenta. Pide a la administración que lo emita con esos datos.';

    private const UNKNOWN = 'Este código no es válido. Revisa que esté bien escrito o pide uno nuevo a la administración.';

    private const EXPIRED = 'Este código venció. Pide a la administración que te envíe uno nuevo.';

    private const USED = 'Este código ya se usó. Si no asociaste esa villa, comunícate con la administración.';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'resident_registration.terms' => ['version' => 'test-terms', 'url' => 'https://example.test/terms'],
            'resident_registration.privacy' => ['version' => 'test-privacy', 'url' => 'https://example.test/privacy'],
        ]);
    }

    public static function matchingContacts(): array
    {
        return [
            'verified email, different case' => ['OWNER@example.test', '0911111111', []],
            'verified phone' => ['other@example.test', '099 123 4567', ['email_verified_at' => null, 'phone_verified_at' => '2026-01-01 00:00:00']],
        ];
    }

    #[DataProvider('matchingContacts')]
    public function test_a_matching_resident_links_the_villa_and_consumes_the_code(string $email, string $phone, array $verification): void
    {
        $resident = $this->resident($verification);
        $villa = $this->invite($email, $phone);

        $this->associate($resident)->assertCreated()->assertExactJson(['data' => [
            'id' => $villa->id, 'stage' => '01', 'block' => '04', 'number' => '12',
        ]]);

        $this->assertDatabaseHas('villa_ownerships', ['villa_id' => $villa->id, 'user_id' => $resident->id, 'ended_at' => null]);
        $this->assertDatabaseMissing('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
        $this->assertDatabaseCount('users', 2);
        $this->associate($resident)->assertUnprocessable()->assertJsonPath('errors.code.0', 'Esta villa ya está en tu cuenta.');
    }

    public static function foreignContacts(): array
    {
        return [
            'different data' => ['other@example.test', '0911111111', []],
            'matching but unverified phone' => ['other@example.test', '0991234567', []],
            'matching but unverified email' => ['owner@example.test', '0911111111', ['email_verified_at' => null, 'phone_verified_at' => '2026-01-01 00:00:00', 'phone_normalized' => '+593922222222']],
        ];
    }

    #[DataProvider('foreignContacts')]
    public function test_a_code_issued_for_other_data_is_rejected_and_stays_usable(string $email, string $phone, array $verification): void
    {
        $resident = $this->resident($verification);
        $villa = $this->invite($email, $phone);

        $this->associate($resident)->assertUnprocessable()->assertJsonPath('errors.code.0', self::MISMATCH);

        $this->assertDatabaseMissing('villa_ownerships', ['villa_id' => $villa->id]);
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);
    }

    public function test_unusable_codes_tell_the_user_what_to_do(): void
    {
        $resident = $this->resident();
        $this->invite('owner@example.test', '0991234567');

        $this->associate($resident, 'ZZZZZZ')->assertUnprocessable()->assertJsonPath('errors.code.0', self::UNKNOWN);
        $this->associate($resident, 'bad')->assertUnprocessable()->assertJsonPath('errors.code.0', self::UNKNOWN);
        DB::table('villa_invitations')->update(['expires_at' => now()]);
        $this->associate($resident)->assertUnprocessable()->assertJsonPath('errors.code.0', self::EXPIRED);
        DB::table('villa_invitations')->update(['consumed_at' => now()]);
        $this->associate($resident)->assertUnprocessable()->assertJsonPath('errors.code.0', self::USED);
        $this->assertDatabaseCount('villa_ownerships', 1);
    }

    public function test_guests_cannot_associate_and_failed_codes_are_limited(): void
    {
        $resident = $this->resident();
        $this->invite('owner@example.test', '0991234567');
        $this->postJson('/api/v1/villas', ['code' => self::CODE])->assertUnauthorized();

        for ($attempt = 0; $attempt < 1000; $attempt++) {
            RateLimiter::hit('invitation-code:all', 86400);
        }

        $this->associate($resident)->assertTooManyRequests();
        $this->assertDatabaseCount('villa_ownerships', 1);
    }

    public function test_validation_of_an_existing_account_code_returns_only_the_villa(): void
    {
        $this->resident();
        $this->invite('owner@example.test', '0911111111');

        $this->postJson('/api/v1/resident-registration/validate', ['code' => self::CODE])
            ->assertOk()->assertExactJson([
                ...config('resident_registration'),
                'existing_account' => true,
                'invitation' => ['villa' => ['stage' => '01', 'block' => '04', 'number' => '12']],
            ]);
    }

    public function test_an_existing_account_cannot_register_a_second_one_with_the_code(): void
    {
        Notification::fake();
        $this->resident();
        $this->invite('second@example.test', '0991234567');
        DB::table('users')->update(['phone_verified_at' => now()]);

        $this->postJson('/api/v1/resident-registration/challenge', ['code' => self::CODE])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Ya tienes una cuenta. Inicia sesión y asocia esta villa desde tu perfil.');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('resident_registration_challenges', 0);
    }

    public function test_an_unused_code_for_an_owned_villa_says_so(): void
    {
        $resident = $this->resident();
        $villa = $this->invite('owner@example.test', '0991234567');
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => User::factory()->create()->id, 'started_at' => now()]);

        $this->associate($resident)->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'Esta villa ya tiene propietario. Comunícate con la administración.');
    }

    private function associate(User $resident, string $code = self::CODE)
    {
        $this->app['auth']->forgetGuards();
        $token = $resident->createToken('test device', ['resident-mobile'])->plainTextToken;

        return $this->withToken($token)->postJson('/api/v1/villas', ['code' => $code]);
    }

    private function resident(array $attributes = []): User
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);
        $user->forceFill(['phone_normalized' => '+593991234567', ...$attributes])->save();
        $villa = Villa::query()->create(['stage' => '01', 'block' => '02', 'number' => '5']);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()]);

        return $user;
    }

    private function invite(string $email, string $phone): Villa
    {
        $villa = Villa::query()->create(['stage' => '01', 'block' => '04', 'number' => '12']);
        DB::table('villa_invitations')->insert([
            'villa_id' => $villa->id, 'created_by' => User::factory()->create()->id, 'name' => 'Example Owner',
            'email' => $email, 'phone' => $phone, 'encrypted_code' => 'unused',
            'code_hash' => hash('sha256', self::CODE), 'created_at' => now(), 'expires_at' => now()->addDay(),
        ]);

        return $villa;
    }
}
