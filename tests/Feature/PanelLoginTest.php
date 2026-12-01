<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PanelLoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PanelLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_password_does_not_authenticate_until_the_email_code_is_verified(): void
    {
        $this->freezeTime();
        Route::get('/_test/panel-private', fn () => 'Private')->middleware(['web', 'auth:web']);
        [$user, $code] = $this->startChallenge();

        $this->assertGuest('web');
        $this->get('/_test/panel-private')->assertRedirect();
        $this->assertGuest('web');

        $this->post('/panel/login/code', ['code' => $code])
            ->assertRedirect('/panel')
            ->assertSessionHas('panel_last_activity_at', now()->timestamp);
        $this->assertAuthenticatedAs($user, 'web');
        $this->get('/_test/panel-private')->assertOk();
    }

    public function test_an_incorrect_code_does_not_authenticate(): void
    {
        [, $code] = $this->startChallenge();

        $this->post('/panel/login/code', ['code' => $code === '000000' ? '000001' : '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest('web');
    }

    public function test_a_code_without_its_pending_session_is_rejected(): void
    {
        [, $code] = $this->startChallenge();
        session()->forget('panel_login_challenge_id');

        $this->post('/panel/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_revoking_the_panel_role_before_verification_prevents_login(): void
    {
        [$user, $code] = $this->startChallenge();
        DB::table('user_roles')->where('user_id', $user->id)->delete();

        $this->post('/panel/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_an_expired_code_does_not_authenticate(): void
    {
        [, $code] = $this->startChallenge();
        $this->travel(5)->minutes();

        $this->post('/panel/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_a_consumed_code_cannot_be_reused_even_with_the_original_challenge_id(): void
    {
        [, $code, $challengeId] = $this->startChallenge();
        $this->post('/panel/login/code', ['code' => $code])->assertRedirect('/panel');
        $this->assertAuthenticated('web');
        Auth::guard('web')->logout();

        $this->withSession(['panel_login_challenge_id' => $challengeId])
            ->post('/panel/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_the_sixth_attempt_is_rejected_even_with_the_correct_code(): void
    {
        [, $code] = $this->startChallenge();
        $wrong = $code === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/panel/login/code', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->post('/panel/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_the_correct_fifth_attempt_authenticates(): void
    {
        [$user, $code] = $this->startChallenge();
        $wrong = $code === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/panel/login/code', ['code' => $wrong])->assertSessionHasErrors('code');
            $this->assertGuest('web');
        }

        $this->post('/panel/login/code', ['code' => $code])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($user, 'web');
    }

    private function startChallenge(): array
    {
        Notification::fake();
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => 'administrator']);

        $response = $this->post('/panel/login', ['email' => $user->email, 'password' => 'password']);
        $response->assertRedirect('/panel/login')->assertSessionHas('panel_login_challenge_id');

        $notification = Notification::sent($user, PanelLoginCode::class)->sole();

        return [$user, $notification->code, session('panel_login_challenge_id')];
    }
}
