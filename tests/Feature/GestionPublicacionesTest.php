<?php

namespace Tests\Feature;

use App\Services\GestionPublicaciones;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GestionPublicacionesTest extends PublicacionesTestCase
{
    public function test_a_publication_is_created_scheduled_with_private_images_and_audited(): void
    {
        $publication = $this->service()->crear($this->admin, $this->data(['publicar_en' => now()->addDay()->toIso8601String()]), [
            UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.png'),
        ]);

        $this->assertSame(2, $publication->imagenes()->count());
        Storage::disk('local')->assertExists($publication->imagenes()->first()->ruta);
        $this->assertDatabaseHas('bitacora', ['accion' => 'publicacion.creada', 'actor_id' => $this->admin->id, 'objeto_id' => $publication->id]);
        $this->getJson('/api/v1/publicaciones')->assertJsonPath('data', []);
        $this->travel(2)->days();
        $this->actingAsResident($this->resident);
        $this->getJson('/api/v1/publicaciones')->assertJsonPath('data.0.id', $publication->id);
    }

    public function test_invalid_data_is_refused_with_nothing_stored(): void
    {
        $invalid = [
            'titulo' => ['titulo' => str_repeat('a', 121)],
            'texto' => ['texto' => str_repeat('a', 2501)],
            'categoria' => ['categoria' => 'otra'],
            'evento_lugar' => ['categoria' => 'convocatoria', 'evento_en' => now()->addDay()->toIso8601String()],
            'evento_en' => ['categoria' => 'general', 'evento_en' => now()->addDay()->toIso8601String(), 'evento_lugar' => 'Casa Club'],
            'vigente_hasta' => ['vigente_hasta' => now()->subDay()->toIso8601String()],
        ];

        foreach ($invalid as $field => $overrides) {
            $this->assertInvalid($field, fn () => $this->service()->crear($this->admin, $this->data($overrides)));
        }
        $this->assertInvalid('imagenes', fn () => $this->service()->crear($this->admin, $this->data(), array_fill(0, 11, UploadedFile::fake()->image('a.jpg'))));
        $this->assertInvalid('imagenes.0', fn () => $this->service()->crear($this->admin, $this->data(), [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]));
        $this->assertDatabaseCount('publicaciones', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_editing_marks_the_publication_and_keeps_the_original(): void
    {
        $publication = $this->publicacion();

        $this->service()->editar($this->admin, $publication, $this->data(['titulo' => 'Corregido']));

        $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertJsonPath('data.editada', true)->assertJsonPath('data.titulo', 'Corregido');
        $entry = DB::table('bitacora')->where('accion', 'publicacion.editada')->sole();
        $this->assertSame('Aviso de prueba', json_decode($entry->valor_anterior, true)['titulo']);
    }

    public function test_leaving_the_call_category_drops_the_event(): void
    {
        $publication = $this->publicacion(['categoria' => 'convocatoria', 'evento_en' => now()->addDay(), 'evento_lugar' => 'Casa Club']);

        $this->service()->editar($this->admin, $publication, $this->data());

        $this->assertNull($publication->refresh()->evento_en);
        $this->assertNull($publication->evento_lugar);
    }

    public function test_an_event_cannot_be_half_cleared(): void
    {
        $publication = $this->publicacion(['categoria' => 'convocatoria', 'evento_en' => now()->addDay(), 'evento_lugar' => 'Casa Club']);

        foreach (['evento_en', 'evento_lugar'] as $field) {
            $this->assertInvalid($field, fn () => $this->service()->editar($this->admin, $publication, $this->data(['categoria' => 'convocatoria', $field => null])));
        }
    }

    public function test_the_validity_cannot_end_before_publishing(): void
    {
        $this->assertInvalid('vigente_hasta', fn () => $this->service()->crear($this->admin, $this->data([
            'publicar_en' => now()->addDays(5)->toIso8601String(), 'vigente_hasta' => now()->addDay()->toIso8601String(),
        ])));
    }

    public function test_images_are_kept_unless_a_new_list_is_sent_and_an_empty_one_removes_them(): void
    {
        $publication = $this->service()->crear($this->admin, $this->data(), [UploadedFile::fake()->image('a.jpg')]);

        $this->service()->editar($this->admin, $publication, $this->data());
        $this->assertSame(1, $publication->imagenes()->count());
        $this->service()->editar($this->admin, $publication, $this->data(), []);
        $this->assertSame(0, $publication->imagenes()->count());
    }

    public function test_a_published_publication_cannot_be_rescheduled(): void
    {
        $publication = $this->publicacion();

        $this->assertInvalid('publicar_en', fn () => $this->service()->editar($this->admin, $publication, $this->data(['publicar_en' => now()->addDay()->toIso8601String()])));
    }

    public function test_a_withdrawn_publication_leaves_the_news_and_is_audited(): void
    {
        $publication = $this->publicacion();

        $this->service()->retirar($this->admin, $publication);

        $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertNotFound();
        $this->assertDatabaseHas('bitacora', ['accion' => 'publicacion.retirada', 'objeto_id' => $publication->id]);
    }

    public function test_the_administration_replies_and_hides_comments(): void
    {
        $publication = $this->publicacion();
        $comment = $publication->comentarios()->create(['user_id' => $this->resident->id, 'texto' => '¿Incluye la etapa 2?', 'creado_en' => now()]);

        $reply = $this->service()->responder($this->admin, $comment, 'Sí, a todas.');
        $this->assertTrue($reply->de_administracion);
        $this->assertDatabaseHas('bitacora', ['accion' => 'comentario.respondido', 'objeto_id' => $reply->id]);
        $this->assertInvalid('texto', fn () => $this->service()->responder($this->admin, $reply, 'Otra'));

        $this->service()->ocultar($this->admin, $comment);
        $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertJsonPath('data.comentarios', []);
        $entry = DB::table('bitacora')->where('accion', 'comentario.oculto')->sole();
        $this->assertSame('¿Incluye la etapa 2?', json_decode($entry->valor_anterior, true)['texto']);
        $this->assertInvalid('texto', fn () => $this->service()->responder($this->admin, $comment->refresh(), 'Tarde'));
    }

    public function test_no_reply_is_added_when_comments_are_disabled(): void
    {
        $publication = $this->publicacion(['comentarios_activos' => false]);
        $comment = $publication->comentarios()->create(['user_id' => $this->resident->id, 'texto' => 'Antes', 'creado_en' => now()]);

        $this->assertInvalid('texto', fn () => $this->service()->responder($this->admin, $comment, 'Respuesta'));
    }

    public function test_the_administration_sees_who_confirmed_and_who_did_not(): void
    {
        $publication = $this->publicacion(['pide_enterado' => true]);
        $pending = $this->resident('Andrea Paz', '2');
        $this->postJson("/api/v1/publicaciones/{$publication->id}/enterado")->assertOk();

        $rows = $this->service()->confirmaciones($this->admin, $publication)->keyBy('user_id');

        $this->assertSame([$this->resident->id, $pending->id], $rows->keys()->sort()->values()->all());
        $this->assertNotNull($rows[$this->resident->id]->confirmado_en);
        $this->assertNull($rows[$pending->id]->confirmado_en);
    }

    public function test_residents_and_accountants_cannot_manage_publications(): void
    {
        DB::table('user_roles')->where('user_id', $this->admin->id)->update(['role' => 'accountant']);
        $publication = $this->publicacion();
        $comment = $publication->comentarios()->create(['user_id' => $this->resident->id, 'texto' => 'Hola', 'creado_en' => now()]);

        foreach ([$this->admin, $this->resident] as $user) {
            foreach ([
                fn () => $this->service()->crear($user, $this->data()),
                fn () => $this->service()->editar($user, $publication, $this->data()),
                fn () => $this->service()->retirar($user, $publication),
                fn () => $this->service()->responder($user, $comment, 'x'),
                fn () => $this->service()->ocultar($user, $comment),
                fn () => $this->service()->confirmaciones($user, $publication),
            ] as $action) {
                try {
                    $action();
                    $this->fail('Management was allowed.');
                } catch (AuthorizationException) {
                    $this->assertDatabaseCount('bitacora', 0);
                }
            }
        }
    }

    private function service(): GestionPublicaciones
    {
        return app(GestionPublicaciones::class);
    }

    private function data(array $overrides = []): array
    {
        return ['categoria' => 'general', 'titulo' => 'Título', 'texto' => 'Texto.', ...$overrides];
    }

    private function assertInvalid(string $field, \Closure $action): void
    {
        try {
            $action();
            $this->fail("Expected an error on {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }
}
