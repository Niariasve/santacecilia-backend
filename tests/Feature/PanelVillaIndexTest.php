<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelVillaIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_can_list_villas_with_their_original_identifiers(): void
    {
        $this->signInToPanel('administrator');
        Villa::query()->create(['etapa' => '02', 'manzana' => '007', 'numero' => '001']);
        Villa::query()->create(['etapa' => '01', 'manzana' => '003', 'numero' => '004']);

        $this->get('/panel/villas')->assertOk()
            ->assertSeeTextInOrder(['01', '003', '004', '02', '007', '001']);
    }

    public function test_an_administrator_sees_an_empty_state(): void
    {
        $this->signInToPanel('administrator');

        $this->get('/panel/villas')->assertOk()->assertSeeText('No villas found.');
    }

    public function test_each_page_contains_only_the_villa_identifiers(): void
    {
        $this->signInToPanel('administrator');

        foreach (range(1, 26) as $number) {
            Villa::query()->create(['etapa' => '01', 'manzana' => '001', 'numero' => sprintf('%03d', $number)]);
        }

        $this->get('/panel/villas')->assertOk()->assertViewHas('villas', fn ($villas): bool =>
            $villas->count() === 25
            && $villas->hasMorePages()
            && array_keys($villas->first()->getAttributes()) === ['etapa', 'manzana', 'numero']
            && $villas->last()->numero === '025');

        $this->get('/panel/villas?page=2')->assertOk()->assertViewHas('villas', fn ($villas): bool =>
            $villas->count() === 1 && ! $villas->hasMorePages() && $villas->first()->numero === '026');
    }

    public function test_a_guest_must_sign_in_to_view_villas(): void
    {
        $this->get('/panel/villas')->assertRedirect('/panel/login');
    }

    public function test_an_accountant_cannot_view_the_administrative_catalog(): void
    {
        $this->signInToPanel('accountant');

        $this->get('/panel/villas')->assertForbidden();
    }

    public function test_an_administrator_without_a_completed_panel_session_is_redirected(): void
    {
        $this->signInToPanel('administrator');
        session()->forget(ExpireIdlePanelSession::LAST_ACTIVITY);

        $this->get('/panel/villas')->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }

    public function test_an_expired_session_cannot_view_villas(): void
    {
        $this->signInToPanel('administrator');
        $this->travel(30)->minutes();

        $this->get('/panel/villas')->assertRedirect('/panel/login');
        $this->assertGuest('web');
    }

    public function test_revoking_the_administrator_role_blocks_an_existing_panel_session(): void
    {
        $user = $this->signInToPanel('administrator');
        DB::table('user_roles')->where('user_id', $user->id)->delete();

        $this->get('/panel/villas')->assertForbidden();
    }

    private function signInToPanel(string $role): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);

        return $user;
    }
}
