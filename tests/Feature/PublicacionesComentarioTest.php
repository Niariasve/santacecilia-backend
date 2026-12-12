<?php

namespace Tests\Feature;

use App\Models\Comentario;
use App\Models\Publicacion;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class PublicacionesComentarioTest extends PublicacionesTestCase
{
    public function test_a_comment_appears_with_the_short_name_and_time(): void
    {
        $publication = $this->publicacion();
        $neighbour = $this->resident('Andrea Paz', '2');

        $this->postJson("/api/v1/publicaciones/{$publication->id}/comentarios", ['texto' => '  ¿Incluye la etapa 2?  '])
            ->assertCreated()->assertJsonPath('data.cantidad_comentarios', 1)
            ->assertJsonPath('data.comentarios.0.autor', 'Carlos M.')
            ->assertJsonPath('data.comentarios.0.texto', '¿Incluye la etapa 2?')
            ->assertJsonPath('data.comentarios.0.propio', true)
            ->assertJsonPath('data.comentarios.0.fecha', now()->toIso8601String());

        $this->actingAsResident($neighbour);
        $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertJsonPath('data.comentarios.0.propio', false)
            ->assertDontSee('Mendoza');
    }

    public function test_disabled_empty_or_long_comments_are_refused(): void
    {
        $closed = $this->publicacion(['comentarios_activos' => false]);
        $this->postJson("/api/v1/publicaciones/{$closed->id}/comentarios", ['texto' => 'Hola'])->assertUnprocessable()
            ->assertJsonPath('errors.texto.0', 'La administración desactivó los comentarios de esta publicación.');

        $url = "/api/v1/publicaciones/{$this->publicacion()->id}/comentarios";
        $this->postJson($url, ['texto' => '   '])->assertUnprocessable()->assertJsonValidationErrors('texto');
        $this->postJson($url, ['texto' => str_repeat('a', 1001)])->assertUnprocessable()->assertJsonValidationErrors('texto');
        $this->assertDatabaseCount('comentarios', 0);
        $this->postJson($url, ['texto' => str_repeat('ñ', 1000)])->assertCreated();
    }

    public function test_hidden_comments_and_their_replies_are_not_shown(): void
    {
        $publication = $this->publicacion();
        $hidden = $this->comment($publication, $this->resident, ['oculto_en' => now()]);
        $this->comment($publication, $this->admin, ['respuesta_a_id' => $hidden->id, 'de_administracion' => true]);
        $shown = $this->comment($publication, $this->resident);
        $this->comment($publication, $this->admin, ['respuesta_a_id' => $shown->id, 'de_administracion' => true]);

        $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertJsonPath('data.cantidad_comentarios', 2)
            ->assertJsonCount(1, 'data.comentarios')->assertJsonPath('data.comentarios.0.id', $shown->id)
            ->assertJsonPath('data.comentarios.0.respuestas.0.autor', 'Administración');
    }

    public function test_a_report_is_kept_once_per_resident(): void
    {
        $comment = $this->comment($this->publicacion(), $this->resident('Andrea Paz', '2'));
        $url = "/api/v1/comentarios/{$comment->id}/reportes";

        $this->postJson($url, ['motivo' => 'spam'])->assertNoContent();
        $this->postJson($url, ['motivo' => 'otro', 'detalle' => 'Repetido'])->assertNoContent();

        $this->assertDatabaseCount('reportes_comentario', 1);
        $this->assertDatabaseHas('reportes_comentario', ['comentario_id' => $comment->id, 'user_id' => $this->resident->id, 'motivo' => 'spam']);
    }

    public function test_the_other_motive_needs_a_detail(): void
    {
        $comment = $this->comment($this->publicacion(), $this->resident('Andrea Paz', '2'));
        $url = "/api/v1/comentarios/{$comment->id}/reportes";

        $this->postJson($url, ['motivo' => 'otro'])->assertUnprocessable()->assertJsonValidationErrors('detalle');
        $this->postJson($url, ['motivo' => 'ninguno'])->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->postJson($url, ['motivo' => 'otro', 'detalle' => 'Insulta a un vecino'])->assertNoContent();
    }

    public function test_own_and_administration_comments_cannot_be_reported(): void
    {
        $publication = $this->publicacion();
        $own = $this->comment($publication, $this->resident);
        $official = $this->comment($publication, $this->admin, ['de_administracion' => true]);

        foreach ([$own, $official] as $comment) {
            $this->postJson("/api/v1/comentarios/{$comment->id}/reportes", ['motivo' => 'spam'])->assertUnprocessable()
                ->assertJsonValidationErrors('comentario');
        }
        $this->assertDatabaseCount('reportes_comentario', 0);
    }

    #[DataProvider('unreachable')]
    public function test_comments_that_are_not_visible_cannot_be_reported(array $publication, array $comment): void
    {
        $target = $this->comment($this->publicacion($publication), $this->resident('Andrea Paz', '2'), $comment);

        $this->postJson("/api/v1/comentarios/{$target->id}/reportes", ['motivo' => 'spam'])->assertNotFound()
            ->assertJsonPath('message', 'Este comentario ya no está disponible. Vuelve a abrir la publicación.');
    }

    public static function unreachable(): array
    {
        return [
            'hidden comment' => [[], ['oculto_en' => '2026-01-01 00:00:00']],
            'withdrawn publication' => [['retirada_en' => '2026-01-01 00:00:00'], []],
        ];
    }

    private function comment(Publicacion $publication, User $author, array $attributes = []): Comentario
    {
        return $publication->comentarios()->create(['user_id' => $author->id, 'texto' => 'Comentario', 'creado_en' => now(), ...$attributes]);
    }
}
