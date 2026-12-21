<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\Comentario;
use App\Models\Publicacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PanelComentariosTest extends PublicacionesTestCase
{
    private Publicacion $publication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publication = $this->publicacion(['titulo' => 'Corte de agua']);
        $this->app['auth']->forgetGuards();
        $this->signIn($this->admin);
    }

    public function test_reported_comments_show_their_author_villa_publication_and_reasons(): void
    {
        $this->comment('Sin reportes');
        $this->report($this->comment('Insulto a un vecino'), 'otro', 'Ataca a <b>mi familia</b>');

        $this->get('/panel/comentarios')->assertOk()
            ->assertSeeText('Insulto a un vecino')->assertDontSeeText('Sin reportes')
            ->assertSeeText('Carlos Alberto Mendoza Vera')->assertSeeText('Villa 01-01-1')->assertSeeText('Corte de agua')
            ->assertSeeText('1 reporte')->assertSee('Ataca a &lt;b&gt;mi familia&lt;/b&gt;', false);
    }

    public function test_the_most_reported_comment_comes_first(): void
    {
        $twice = $this->comment('Dos reportes', now()->subDay());
        $this->report($twice, 'spam');
        $this->report($twice, 'ofensivo', null, $this->resident('Luis Vera', '3'));
        $this->report($this->comment('Un reporte'), 'spam');

        $this->get('/panel/comentarios')->assertSeeTextInOrder(['Dos reportes', 'Un reporte']);
    }

    public function test_hiding_a_comment_removes_it_for_residents_and_is_audited(): void
    {
        $comment = $this->comment('Insulto a un vecino');
        $this->report($comment, 'ofensivo');

        $this->from('/panel/comentarios')->post("/panel/comentarios/{$comment->id}/hide")
            ->assertRedirect('/panel/comentarios')->assertSessionHas('status');

        $this->get('/panel/comentarios')->assertSeeText('No hay comentarios reportados por revisar.');
        $this->get('/panel/comentarios?filtro=ocultos')->assertSeeText('Insulto a un vecino')->assertSeeText('Ocultado por Example Admin');
        $entry = DB::table('bitacora')->where('accion', 'comentario.oculto')->sole();
        $this->assertSame([$this->admin->id, 'Insulto a un vecino'], [(int) $entry->actor_id, json_decode($entry->valor_anterior, true)['texto']]);

        $this->actingAsResident($this->resident);
        $this->getJson("/api/v1/publicaciones/{$this->publication->id}")->assertOk()
            ->assertJsonPath('data.comentarios', [])->assertJsonPath('data.cantidad_comentarios', 0);
    }

    public function test_an_unreported_comment_can_be_hidden_and_official_replies_are_not_listed(): void
    {
        $comment = $this->comment('Inapropiado sin reportes');
        $this->publication->comentarios()->create(['user_id' => $this->admin->id, 'de_administracion' => true, 'texto' => 'Respuesta oficial', 'creado_en' => now()]);

        $this->get('/panel/comentarios?filtro=visibles')->assertSeeText('Inapropiado sin reportes')->assertDontSeeText('Respuesta oficial');
        $this->post("/panel/comentarios/{$comment->id}/hide")->assertRedirect();

        $this->assertNotNull($comment->refresh()->oculto_en);
    }

    public function test_an_unknown_filter_returns_to_the_reported_list(): void
    {
        foreach (['filtro=otro', 'filtro[]=ocultos'] as $query) {
            $this->get("/panel/comentarios?{$query}")->assertRedirect('/panel/comentarios')->assertSessionHasErrors('filtro');
        }
    }

    public function test_accountants_residents_and_guests_cannot_moderate(): void
    {
        $comment = $this->comment('Hola');
        $accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $accountant->id, 'role' => 'accountant']);

        foreach ([$accountant, $this->resident] as $user) {
            $this->signIn($user);
            $this->get('/panel/comentarios')->assertForbidden();
            $this->post("/panel/comentarios/{$comment->id}/hide")->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post("/panel/comentarios/{$comment->id}/hide")->assertRedirect('/panel/login');
        $this->assertNull($comment->refresh()->oculto_en);
    }

    private function comment(string $text, ?\DateTimeInterface $at = null): Comentario
    {
        return $this->publication->comentarios()->create(['user_id' => $this->resident->id, 'texto' => $text, 'creado_en' => $at ?? now()]);
    }

    private function report(Comentario $comment, string $reason, ?string $detail = null, ?User $by = null): void
    {
        DB::table('reportes_comentario')->insert([
            'comentario_id' => $comment->id, 'user_id' => ($by ?? $this->resident('Andrea Paz', '2'.$comment->id))->id,
            'motivo' => $reason, 'detalle' => $detail, 'creado_en' => now(),
        ]);
    }

    private function signIn(User $user): void
    {
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
    }
}
