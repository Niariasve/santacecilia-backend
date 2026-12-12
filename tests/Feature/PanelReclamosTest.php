<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\Reclamo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PanelReclamosTest extends ReclamosTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['auth']->forgetGuards();
        $this->signIn($this->admin);
    }

    public function test_the_inbox_lists_claims_with_their_deadline_label(): void
    {
        $this->reclamo(['asunto' => 'Abierto', 'vence_en' => now()->addHours(20)]);
        $this->reclamo(['asunto' => 'Atrasado', 'vence_en' => now()->subHours(4)]);
        $this->reclamo(['asunto' => 'Pausado', 'estado' => Reclamo::EN_ESPERA, 'pausado_en' => now()]);
        $this->reclamo(['asunto' => 'Terminado', 'estado' => Reclamo::RESUELTO]);

        $this->get('/panel/reclamos')->assertOk()
            ->assertSeeText('Quedan 20 h')->assertSeeText('Vencido · 4 h')
            ->assertSeeText('En pausa')->assertSeeText('Cumplido');
    }

    public function test_the_overdue_filter_shows_only_overdue_claims(): void
    {
        $this->reclamo(['asunto' => 'Al día']);
        $this->reclamo(['asunto' => 'Atrasado', 'vence_en' => now()->subHour()]);

        $this->get('/panel/reclamos?vencidos=1')->assertOk()->assertSeeText('Atrasado')->assertDontSeeText('Al día');
        $this->get('/panel/reclamos?estado=Resuelto')->assertOk()->assertSeeText('No hay reclamos con estos filtros.');
    }

    public function test_an_invalid_filter_returns_to_the_unfiltered_inbox_with_the_error(): void
    {
        $this->get('/panel/reclamos?prioridad=nada')->assertRedirect('/panel/reclamos')->assertSessionHasErrors('prioridad');
    }

    public function test_opening_a_claim_assigns_it_and_shows_its_detail(): void
    {
        $reclamo = $this->reclamo();

        $this->get("/panel/reclamos/{$reclamo->id}")->assertOk()
            ->assertSeeText('Sale agua de una tapa.')->assertSeeText('Asignado');
        $this->assertSame(Reclamo::ASIGNADO, $reclamo->fresh()->estado);
    }

    public function test_the_administrator_sets_the_priority(): void
    {
        $reclamo = $this->reclamo();

        $this->post("/panel/reclamos/{$reclamo->id}/priority", ['prioridad' => 'urgente'])
            ->assertRedirect("/panel/reclamos/{$reclamo->id}");

        $this->get('/panel/reclamos')->assertSee('>Urgente</span>', false);
    }

    public function test_a_missing_or_malformed_priority_is_rejected_and_keeps_the_current_one(): void
    {
        $reclamo = $this->reclamo(['prioridad' => 'alta']);
        $url = "/panel/reclamos/{$reclamo->id}/priority";

        foreach ([[], ['prioridad' => ''], ['prioridad' => ['a']]] as $payload) {
            $this->post($url, $payload)->assertRedirect()->assertSessionHasErrors('prioridad');
        }

        $this->assertSame('alta', $reclamo->fresh()->prioridad);
        $this->assertDatabaseMissing('bitacora', ['accion' => 'reclamo.priorizado']);
    }

    public function test_accountants_cannot_reach_claims(): void
    {
        $reclamo = $this->reclamo();
        $accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $accountant->id, 'role' => 'accountant']);
        $this->signIn($accountant);

        $this->get('/panel/reclamos')->assertForbidden();
        $this->get("/panel/reclamos/{$reclamo->id}")->assertForbidden();
        $this->post("/panel/reclamos/{$reclamo->id}/priority", ['prioridad' => 'alta'])->assertForbidden();
        $this->get('/panel')->assertDontSee('/panel/reclamos');
        $this->assertSame(Reclamo::NUEVO, $reclamo->fresh()->estado);
    }

    private function signIn(User $user): void
    {
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
    }
}
