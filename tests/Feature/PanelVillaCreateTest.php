<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelVillaCreateTest extends TestCase
{
    use RefreshDatabase;

    private const IDENTITY = ['stage' => '02', 'block' => '007', 'number' => '001'];

    public function test_an_administrator_can_open_the_form_from_the_list_and_save_a_villa(): void
    {
        $this->signIn('administrator');
        $this->get('/panel/villas')->assertOk()->assertSee('href="'.url('/panel/villas/create').'"', false);
        $this->get('/panel/villas/create')->assertOk()->assertSeeTextInOrder(['Etapa', 'Manzana', 'Número']);

        $response = $this->post('/panel/villas', [...self::IDENTITY, 'id' => '987654']);
        $villa = Villa::query()->sole();
        $response->assertRedirect("/panel/villas/{$villa->id}")->assertSessionHas('status', 'Villa creada correctamente.');
        $this->assertDatabaseHas('villas', self::IDENTITY);
        $this->assertDatabaseMissing('villas', ['id' => 987654]);
    }

    public function test_a_duplicate_shows_a_spanish_error_and_does_not_create_another_villa(): void
    {
        $this->signIn('administrator');
        Villa::query()->create(self::IDENTITY);

        $this->from('/panel/villas/create')->post('/panel/villas', self::IDENTITY)
            ->assertRedirect('/panel/villas/create')
            ->assertSessionHasErrors(['number' => 'Ya existe una villa con esa etapa, manzana y número.'])
            ->assertSessionHasInput('number', '001');
        $this->assertDatabaseCount('villas', 1);
    }

    public function test_all_three_fields_are_required_and_invalid_input_is_not_saved(): void
    {
        $this->signIn('administrator');

        $this->from('/panel/villas/create')->post('/panel/villas', [])
            ->assertRedirect('/panel/villas/create')->assertSessionHasErrors(['stage', 'block', 'number']);
        $this->assertDatabaseCount('villas', 0);
    }

    public function test_an_accountant_cannot_open_the_form_or_submit_it_directly(): void
    {
        $this->signIn('accountant');

        $this->get('/panel/villas/create')->assertForbidden();
        $this->post('/panel/villas', self::IDENTITY)->assertForbidden();
        $this->assertDatabaseCount('villas', 0);
    }

    public function test_expired_sessions_and_guests_cannot_create_a_villa(): void
    {
        $this->post('/panel/villas', self::IDENTITY)->assertRedirect('/panel/login');
        $this->signIn('administrator');
        $this->travel(30)->minutes();

        $this->post('/panel/villas', self::IDENTITY)->assertRedirect('/panel/login');
        $this->assertGuest('web');
        $this->assertDatabaseCount('villas', 0);
    }

    private function signIn(string $role): void
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
    }
}
