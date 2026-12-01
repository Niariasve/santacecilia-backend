<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelSessionNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_panel_sends_administrators_to_the_villa_catalog(): void
    {
        $this->signIn('administrator');

        $this->get('/panel')->assertRedirect('/panel/villas');
        $this->get('/panel/villas')->assertOk()->assertSeeText('Cerrar sesión');
    }

    public function test_accountants_see_a_home_without_administrative_catalog_access(): void
    {
        $this->signIn('accountant');

        $this->get('/panel')->assertOk()->assertSeeText('Área de contabilidad')
            ->assertSeeText('Cerrar sesión')->assertDontSee('/panel/villas');
        $this->get('/panel/villas')->assertForbidden();
    }

    public function test_a_user_whose_role_was_revoked_cannot_open_the_panel(): void
    {
        $user = $this->signIn('administrator');
        DB::table('user_roles')->where('user_id', $user->id)->delete();

        $this->get('/panel')->assertForbidden();
        $this->post('/panel/logout')->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }

    public function test_logout_invalidates_the_current_web_session_without_revoking_mobile_tokens(): void
    {
        $user = $this->signIn('administrator');
        $token = $user->createToken('mobile-test')->accessToken;
        $this->withSession(['private_state' => 'clear me', '_token' => str_repeat('x', 40)]);

        $this->get('/panel/logout')->assertMethodNotAllowed();
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/panel/logout')->assertRedirect('/panel/login')
            ->assertSessionMissing('private_state')->assertSessionMissing(ExpireIdlePanelSession::LAST_ACTIVITY);
        $this->assertNotSame(str_repeat('x', 40), session()->token());
        $this->assertGuest('web');
        $this->get('/panel/villas')->assertRedirect('/panel/login');
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->id]);
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);

        return $user;
    }
}
