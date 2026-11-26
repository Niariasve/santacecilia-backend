<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PanelSessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_login_clears_an_authenticated_session_at_exactly_thirty_minutes(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->withSession([
            'panel_last_activity_at' => now()->timestamp,
            'private_state' => 'must be cleared',
        ]);

        $this->travel(30)->minutes();

        $this->get('/panel/login')->assertOk()->assertSessionMissing('private_state');
        $this->assertGuest('web');
    }

    public function test_panel_activity_renews_the_deadline_but_public_activity_does_not(): void
    {
        Route::get('/_test/panel', fn () => 'Protected')
            ->middleware(['web', ExpireIdlePanelSession::class, 'auth:web']);
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->withSession(['panel_last_activity_at' => now()->timestamp]);

        $this->travel(29)->minutes();
        $this->get('/_test/panel')->assertOk()->assertSessionHas('panel_last_activity_at', now()->timestamp);

        $this->travel(29)->minutes();
        $this->get('/')->assertOk();
        $this->assertAuthenticatedAs($user, 'web');
        $this->travel(1)->minute();
        $this->get('/_test/panel')->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }

    public function test_an_authenticated_session_without_a_panel_timestamp_cannot_enter_the_panel(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->get('/panel/login')->assertOk();
        $this->assertGuest('web');
    }

    public function test_mobile_bearer_authentication_is_not_subject_to_panel_inactivity(): void
    {
        Route::get('/_test/mobile', fn (Request $request) => ['id' => $request->user()->id])
            ->middleware('auth:sanctum');
        $user = User::factory()->create();
        $token = $user->createToken('mobile-timeout-test')->plainTextToken;
        $this->actingAs($user, 'web')->withSession(['panel_last_activity_at' => now()->timestamp]);

        $this->travel(31)->minutes();
        $this->get('/panel/login')->assertOk();
        $this->assertGuest('web');
        $this->withToken($token)->getJson('/_test/mobile')->assertOk()->assertExactJson(['id' => $user->id]);
    }

    public function test_a_forbidden_request_does_not_extend_the_idle_deadline(): void
    {
        $this->freezeTime();
        Route::get('/_test/panel-denied', fn () => abort(403))
            ->middleware(['web', ExpireIdlePanelSession::class, 'auth:web']);
        $lastActivity = now()->timestamp;
        $this->actingAs(User::factory()->create(), 'web')->withSession(['panel_last_activity_at' => $lastActivity]);

        $this->travel(1799)->seconds();
        $this->get('/_test/panel-denied')->assertForbidden()->assertSessionHas('panel_last_activity_at', $lastActivity);
        $this->travel(1)->second();
        $this->get('/_test/panel-denied')->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }
}
