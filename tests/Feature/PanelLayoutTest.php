<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_get_the_shared_navigation_with_the_current_section_marked(): void
    {
        $this->signIn('administrator');

        foreach (['/panel/villas', '/panel/villas/create'] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertSee('aria-label="Menú principal"', false)
                ->assertSeeText('Cerrar sesión');

            $this->assertMatchesRegularExpression('#href="[^"]*/panel/villas"\s+aria-current="page"#', $response->getContent());
        }
    }

    public function test_accountants_get_the_shared_layout_without_administrative_links(): void
    {
        $this->signIn('accountant');

        $this->get('/panel')->assertOk()
            ->assertSee('aria-label="Menú principal"', false)
            ->assertDontSee('/panel/villas')
            ->assertSeeText('Cerrar sesión');
    }

    private function signIn(string $role): void
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
    }
}
