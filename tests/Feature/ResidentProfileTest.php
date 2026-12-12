<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use App\Notifications\ContactChangeCode;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $resident;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');

        $this->resident = User::factory()->create(['name' => 'Example Resident', 'email' => 'resident@example.test']);
        $this->resident->forceFill(['phone' => '0991111111', 'phone_normalized' => '+593991111111'])->save();
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '1']);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $this->resident->id, 'started_at' => now()]);
        $this->withToken($this->resident->createToken('test device', ['resident-mobile'])->plainTextToken);
    }

    public function test_the_profile_shows_contact_data_photo_and_accepted_privacy(): void
    {
        DB::table('user_legal_acceptances')->insert([
            'user_id' => $this->resident->id, 'terms_version' => '1.0', 'privacy_version' => '1.2', 'accepted_at' => '2026-10-01 00:00:00',
        ]);

        $this->getJson('/api/v1/me')->assertOk()->assertExactJson(['data' => [
            'id' => $this->resident->id, 'name' => 'Example Resident', 'email' => 'resident@example.test', 'phone' => '0991111111',
            'photo_url' => null, 'emergency_contact' => null,
            'privacy' => ['version' => '1.2', 'accepted_at' => '2026-10-01T00:00:00+00:00'],
        ]]);
    }

    public function test_the_emergency_contact_is_saved_and_removed(): void
    {
        $this->patchJson('/api/v1/me', ['emergency_contact' => ['name' => 'Ana Mendoza', 'phone' => '098 765 4321']])
            ->assertOk()->assertJsonPath('data.emergency_contact', ['name' => 'Ana Mendoza', 'phone' => '+593987654321', 'relationship' => null]);

        $this->patchJson('/api/v1/me', [])->assertOk()->assertJsonPath('data.emergency_contact.name', 'Ana Mendoza');
        $this->patchJson('/api/v1/me', ['emergency_contact' => null])->assertOk()->assertJsonPath('data.emergency_contact', null);
    }

    public function test_an_incomplete_or_foreign_emergency_contact_is_rejected(): void
    {
        $this->patchJson('/api/v1/me', ['emergency_contact' => ['relationship' => 'Hija']])
            ->assertUnprocessable()->assertJsonValidationErrors(['emergency_contact.name', 'emergency_contact.phone']);
        $this->patchJson('/api/v1/me', ['emergency_contact' => ['name' => 'Ana', 'phone' => '+14155550100']])
            ->assertUnprocessable()->assertJsonValidationErrors('emergency_contact.phone');
        $this->assertDatabaseHas('users', ['id' => $this->resident->id, 'emergency_contact_name' => null]);
    }

    public function test_a_new_email_is_saved_only_after_it_is_verified(): void
    {
        $this->patchJson('/api/v1/me', ['email' => 'new@example.test'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Verifica tu correo nuevo para guardarlo.');

        $id = $this->postJson('/api/v1/me/contact-changes', ['channel' => 'email', 'value' => 'New@Example.test', 'current_password' => 'password'])
            ->assertCreated()->json('challenge_id');
        $code = Notification::sent(new AnonymousNotifiable(), ContactChangeCode::class)->sole()->code;
        $this->postJson("/api/v1/me/contact-changes/{$id}/verify", ['otp' => $code === '000000' ? '000001' : '000000'])
            ->assertUnprocessable()->assertJsonPath('errors.otp.0', 'El código no es correcto. Revisa el mensaje o pide uno nuevo.');
        $this->assertSame('resident@example.test', $this->resident->refresh()->email);
        $this->postJson("/api/v1/me/contact-changes/{$id}/verify", ['otp' => $code])->assertNoContent();

        $this->patchJson('/api/v1/me', ['email' => 'new@example.test'])->assertOk()->assertJsonPath('data.email', 'new@example.test');
        $this->assertNotNull($this->resident->refresh()->email_verified_at);
        $this->assertDatabaseCount('contact_change_challenges', 0);
    }

    public function test_a_new_phone_is_verified_by_sms(): void
    {
        $sms = $this->fakeSms();
        $id = $this->postJson('/api/v1/me/contact-changes', ['channel' => 'sms', 'value' => '099 222 2222', 'current_password' => 'password'])
            ->assertCreated()->json('challenge_id');
        $this->assertSame('+593992222222', $sms->sent[0][0]);
        preg_match('/[0-9]{6}/', $sms->sent[0][1], $match);
        $this->postJson("/api/v1/me/contact-changes/{$id}/verify", ['otp' => $match[0]])->assertNoContent();

        $this->patchJson('/api/v1/me', ['phone' => '0992222222'])->assertOk()->assertJsonPath('data.phone', '0992222222');
        $this->resident->refresh();
        $this->assertSame('+593992222222', $this->resident->phone_normalized);
        $this->assertNotNull($this->resident->phone_verified_at);
    }

    public function test_an_unusable_phone_or_contact_is_explained_in_spanish(): void
    {
        DB::table('users')->where('id', $this->resident->id)->update(['phone_normalized' => null]);

        $this->patchJson('/api/v1/me', ['phone' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson('/api/v1/me', ['emergency_contact' => 'x'])->assertUnprocessable()
            ->assertJsonPath('errors.emergency_contact.0', 'Revisa los datos de tu contacto de emergencia.');
    }

    public function test_taken_and_foreign_contact_data_cannot_be_requested(): void
    {
        $this->fakeSms();
        User::factory()->create(['email' => 'taken@example.test'])->forceFill(['phone_normalized' => '+593993333333'])->save();

        $this->postJson('/api/v1/me/contact-changes', ['channel' => 'email', 'value' => 'TAKEN@example.test', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.value.0', 'Ese correo ya está registrado en otra cuenta. Usa otro.');
        $this->postJson('/api/v1/me/contact-changes', ['channel' => 'sms', 'value' => '0993333333', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.value.0', 'Ese celular ya está registrado en otra cuenta. Usa otro.');
        $this->postJson('/api/v1/me/contact-changes', ['channel' => 'sms', 'value' => '+14155550100', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->assertDatabaseCount('contact_change_challenges', 0);
    }

    public function test_a_contact_change_needs_the_current_password(): void
    {
        $request = ['channel' => 'email', 'value' => 'new@example.test'];

        $this->postJson('/api/v1/me/contact-changes', $request)->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Escribe tu contraseña actual.');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->travel(61)->seconds();
            $this->postJson('/api/v1/me/contact-changes', [...$request, 'current_password' => 'wrong'])->assertUnprocessable()
                ->assertJsonPath('errors.current_password.0', 'La contraseña no es correcta. Escríbela de nuevo o recupérala desde el inicio de sesión.');
        }
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/me/contact-changes', [...$request, 'current_password' => 'password'])->assertTooManyRequests();

        Notification::assertNothingSent();
        $this->assertDatabaseCount('contact_change_challenges', 0);
    }

    public function test_a_verified_code_only_serves_its_owner_and_destination_and_voids_recovery_codes(): void
    {
        $other = User::factory()->create();
        DB::table('contact_change_challenges')->insert([
            'id' => '00000000-0000-4000-8000-000000000001', 'user_id' => $other->id, 'channel' => 'email',
            'destination' => 'new@example.test', 'code_hash' => str_repeat('0', 64), 'created_at' => now(),
            'expires_at' => now()->addMinutes(5), 'verified_at' => now(),
        ]);
        DB::table('resident_password_reset_challenges')->insert([
            'id' => '00000000-0000-4000-8000-000000000002', 'user_id' => $this->resident->id,
            'code_hash' => str_repeat('0', 64), 'created_at' => now(), 'expires_at' => now()->addMinutes(5),
        ]);
        $this->patchJson('/api/v1/me', ['email' => 'new@example.test'])->assertUnprocessable();

        DB::table('contact_change_challenges')->update(['user_id' => $this->resident->id]);
        $this->patchJson('/api/v1/me', ['email' => 'another@example.test'])->assertUnprocessable();
        $this->assertDatabaseCount('resident_password_reset_challenges', 1);

        $this->patchJson('/api/v1/me', ['email' => 'new@example.test'])->assertOk();
        $this->assertDatabaseCount('resident_password_reset_challenges', 0);
    }

    public function test_codes_expire_run_out_of_attempts_and_respect_a_cooldown(): void
    {
        $request = ['channel' => 'email', 'value' => 'new@example.test', 'current_password' => 'password'];
        $id = $this->postJson('/api/v1/me/contact-changes', $request)->assertCreated()->json('challenge_id');
        $this->postJson('/api/v1/me/contact-changes', $request)->assertTooManyRequests();
        $code = Notification::sent(new AnonymousNotifiable(), ContactChangeCode::class)->sole()->code;
        $verify = "/api/v1/me/contact-changes/{$id}/verify";

        DB::table('contact_change_challenges')->update(['failed_attempts' => 5]);
        $this->postJson($verify, ['otp' => $code])->assertUnprocessable()
            ->assertJsonPath('errors.otp.0', 'Demasiados intentos con este código. Pide uno nuevo.');
        DB::table('contact_change_challenges')->update(['failed_attempts' => 0, 'expires_at' => now()]);
        $this->postJson($verify, ['otp' => $code])->assertUnprocessable()
            ->assertJsonPath('errors.otp.0', 'El código venció. Pide uno nuevo.');
    }

    public function test_the_photo_is_private_replaceable_and_removable(): void
    {
        $first = $this->postJson('/api/v1/me/photo', ['photo' => $this->png()])->assertOk();
        $this->assertStringContainsString('expiration=', $first->json('data.photo_url'));
        $old = $this->resident->refresh()->profile_photo_path;
        Storage::disk('local')->assertExists($old);

        $this->postJson('/api/v1/me/photo', ['photo' => $this->png()])->assertOk();
        Storage::disk('local')->assertMissing($old);
        $current = $this->resident->refresh()->profile_photo_path;

        $this->deleteJson('/api/v1/me/photo')->assertOk()->assertJsonPath('data.photo_url', null);
        Storage::disk('local')->assertMissing($current);
    }

    public function test_only_small_jpg_or_png_photos_are_accepted(): void
    {
        foreach ([UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'), UploadedFile::fake()->image('big.jpg')->size(5121)] as $file) {
            $this->postJson('/api/v1/me/photo', ['photo' => $file])->assertUnprocessable()->assertJsonValidationErrors('photo');
        }
        $this->assertNull($this->resident->refresh()->profile_photo_path);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->image('me.png', 10, 10);
    }

    private function fakeSms(): SmsSender
    {
        $sms = new class () implements SmsSender {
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
        $this->app->instance(SmsSender::class, $sms);

        return $sms;
    }
}
