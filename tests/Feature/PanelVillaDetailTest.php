<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelVillaDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_can_open_the_villa_detail_from_the_list(): void
    {
        $this->signIn('administrator');
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);
        $url = "/panel/villas/{$villa->id}";

        $this->get('/panel/villas')->assertOk()->assertSee('href="'.url($url).'"', false);
        $this->get($url)->assertOk()->assertSee('lang="es"', false)
            ->assertViewHas('villa', fn (Villa $item): bool => array_keys($item->getAttributes()) === ['id', 'stage', 'block', 'number', 'has_active_owner', 'has_pending_invitation'])
            ->assertSeeTextInOrder(['Etapa', '02', 'Manzana', '007', 'Número', '001'])
            ->assertDontSeeText('Propietario')
            ->assertSeeText('Sin registrar');
    }

    public function test_an_accountant_cannot_access_a_detail_or_discover_whether_it_exists(): void
    {
        $this->signIn('accountant');
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);

        $this->get("/panel/villas/{$villa->id}")->assertForbidden();
        $this->get('/panel/villas/999')->assertForbidden();
    }

    public function test_an_expired_administrator_session_cannot_access_a_detail(): void
    {
        $this->signIn('administrator');
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);
        $this->travel(30)->minutes();

        $this->get("/panel/villas/{$villa->id}")->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }

    public function test_a_missing_villa_returns_not_found_for_an_administrator(): void
    {
        $this->signIn('administrator');

        $this->get('/panel/villas/999')->assertNotFound();
        $this->get('/panel/villas/9999999999999999999')->assertNotFound();
    }

    public function test_revoking_the_administrator_role_blocks_a_previously_accessible_detail(): void
    {
        $user = $this->signIn('administrator');
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);

        $this->get("/panel/villas/{$villa->id}")->assertOk();
        DB::table('user_roles')->where('user_id', $user->id)->delete();
        $this->get("/panel/villas/{$villa->id}")->assertForbidden();
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);

        return $user;
    }
}
