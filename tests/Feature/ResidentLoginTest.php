<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResidentLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_signs_in_by_normalized_phone_or_email_and_uses_a_real_device_token(): void
    {
        $resident = $this->resident();

        foreach (['099 000 0001', 'resident@example.test'] as $identifier) {
            $token = $this->postJson('/api/v1/auth/login', [
                'identifier' => $identifier, 'password' => 'example123', 'device_name' => 'Example phone',
            ])->assertOk()->json('token');
            $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $resident->id);
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_credentials_do_not_reveal_missing_accounts_and_disabled_residents_cannot_sign_in(): void
    {
        $resident = $this->resident();
        $input = ['password' => 'incorrect123', 'device_name' => 'Example phone'];
        $missing = $this->postJson('/api/v1/auth/login', [...$input, 'identifier' => 'missing@example.test'])
            ->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', [...$input, 'identifier' => $resident->email])
            ->assertUnauthorized()->assertExactJson($missing->json());

        DB::table('users')->where('id', $resident->id)->update(['deactivated_at' => now()]);
        $this->postJson('/api/v1/auth/login', [...$input, 'identifier' => $resident->email, 'password' => 'example123'])
            ->assertForbidden()->assertJsonPath('code', 'account_disabled');
        $this->postJson('/api/v1/auth/login', [...$input, 'identifier' => '0990000001', 'password' => 'example123'])
            ->assertForbidden()->assertJsonPath('code', 'account_disabled');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    private function resident(): User
    {
        $user = User::factory()->create(['email' => 'resident@example.test', 'password' => 'example123']);
        DB::table('users')->where('id', $user->id)->update(['phone_normalized' => '+593990000001']);
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '001']);
        DB::table('villa_ownerships')->insert(['user_id' => $user->id, 'villa_id' => $villa->id, 'started_at' => now()]);

        return $user;
    }
}
