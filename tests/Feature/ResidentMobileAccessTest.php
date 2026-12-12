<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResidentMobileAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY = 'resident-mobile';

    public function test_only_the_authenticated_resident_and_their_current_villas_are_returned(): void
    {
        $resident = User::factory()->create(['name' => 'Example Resident', 'email' => 'resident@example.test']);
        $other = User::factory()->create();
        $current = $this->linkVilla($resident, '001');
        $this->linkVilla($resident, '002', ended: true);
        $foreignVilla = $this->linkVilla($other, '003');
        $token = $resident->createToken('test device', [self::ABILITY])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertExactJson(['data' => [
            'id' => $resident->id, 'name' => 'Example Resident', 'email' => 'resident@example.test', 'phone' => null,
            'photo_url' => null, 'emergency_contact' => null, 'privacy' => null,
        ]]);
        $this->getJson("/api/v1/villas?villa_id={$foreignVilla->id}&user_id={$other->id}")
            ->assertOk()->assertExactJson(['data' => [[
                'id' => $current->id, 'stage' => '02', 'block' => '007', 'number' => '001',
            ]]]);

        DB::table('villa_ownerships')->where('villa_id', $current->id)->update(['ended_at' => now()]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/villas')->assertForbidden();
    }

    public function test_logout_revokes_only_the_presented_device_token(): void
    {
        $resident = User::factory()->create();
        $this->linkVilla($resident, '001');
        $first = $resident->createToken('first device', [self::ABILITY]);
        $second = $resident->createToken('second device', [self::ABILITY]);

        $this->withToken($first->plainTextToken)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $first->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $second->accessToken->id]);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/villas')->assertUnauthorized();
        $this->withToken($second->plainTextToken)->getJson('/api/v1/villas')->assertOk();
    }

    public static function panelRoles(): array
    {
        return [['administrator'], ['accountant']];
    }

    #[DataProvider('panelRoles')]
    public function test_a_panel_role_cannot_use_resident_routes_even_with_a_villa_and_token(string $role): void
    {
        $user = User::factory()->create();
        $this->linkVilla($user, '001');
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $token = $user->createToken('test device', [self::ABILITY])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_a_guest_a_web_session_and_an_unscoped_token_are_not_mobile_credentials(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $user = User::factory()->create();
        $this->linkVilla($user, '001');
        $token = $user->createToken('unrelated device')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($user, 'web')->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_an_unverified_resident_cannot_read_mobile_data_or_revoke_the_token(): void
    {
        $resident = User::factory()->create(['email_verified_at' => null]);
        $this->linkVilla($resident, '001');
        $device = $resident->createToken('test device', [self::ABILITY]);

        foreach ([['GET', '/api/v1/me'], ['GET', '/api/v1/villas'], ['POST', '/api/v1/auth/logout']] as [$method, $uri]) {
            $this->app['auth']->forgetGuards();
            $this->withToken($device->plainTextToken)->json($method, $uri)->assertForbidden();
        }

        $this->assertDatabaseHas('personal_access_tokens', ['id' => $device->accessToken->id]);
    }

    private function linkVilla(User $user, string $number, bool $ended = false): Villa
    {
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => $number]);
        DB::table('villa_ownerships')->insert([
            'villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()->subDay(),
            'ended_at' => $ended ? now() : null,
        ]);

        return $villa;
    }
}
