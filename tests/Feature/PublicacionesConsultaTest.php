<?php

namespace Tests\Feature;

use App\Models\User;

class PublicacionesConsultaTest extends PublicacionesTestCase
{
    public function test_pinned_publications_come_first_and_then_the_newest(): void
    {
        $old = $this->publicacion(['publicar_en' => now()->subDays(3)]);
        $new = $this->publicacion(['publicar_en' => now()->subMinute()]);
        $pinned = $this->publicacion(['publicar_en' => now()->subDays(9), 'fijada' => true]);

        $response = $this->getJson('/api/v1/publicaciones')->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame([$pinned->id, $new->id, $old->id], array_column($response->json('data'), 'id'));
    }

    public function test_expired_scheduled_and_withdrawn_publications_are_not_available(): void
    {
        $hidden = [
            $this->publicacion(['vigente_hasta' => now()]),
            $this->publicacion(['publicar_en' => now()->addMinute()]),
            $this->publicacion(['retirada_en' => now()]),
        ];

        $this->getJson('/api/v1/publicaciones')->assertOk()->assertJsonPath('data', []);
        foreach ($hidden as $publication) {
            $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertNotFound()
                ->assertJsonPath('message', 'Esta publicación ya no está disponible. Vuelve a Noticias.');
        }
    }

    public function test_publications_are_filtered_by_category(): void
    {
        $this->publicacion();
        $cut = $this->publicacion(['categoria' => 'corte_servicio']);

        $response = $this->getJson('/api/v1/publicaciones?categoria=corte_servicio')->assertOk();
        $this->assertSame([$cut->id], array_column($response->json('data'), 'id'));

        $this->getJson('/api/v1/publicaciones?categoria=otra')->assertUnprocessable()->assertJsonValidationErrors('categoria');
    }

    public function test_the_detail_carries_event_private_images_and_edit_mark(): void
    {
        $publication = $this->publicacion([
            'categoria' => 'convocatoria', 'evento_en' => now()->addDays(8), 'evento_lugar' => 'Casa Club', 'editada_en' => now(),
        ]);
        $publication->imagenes()->create(['ruta' => 'publicaciones/foto.jpg', 'orden' => 0]);

        $data = $this->getJson("/api/v1/publicaciones/{$publication->id}")->assertOk()->json('data');

        $this->assertTrue($data['editada']);
        $this->assertSame(['fecha' => now()->addDays(8)->toIso8601String(), 'lugar' => 'Casa Club'], $data['evento']);
        $this->assertStringContainsString('expiration=', $data['imagenes'][0]);
        $this->assertSame(['me_gusta' => 0, 'util' => 0], $data['reacciones']);
        $this->assertSame([], $data['comentarios']);
    }

    public function test_oversized_numbers_are_not_server_errors(): void
    {
        $this->getJson('/api/v1/publicaciones/99999999999999999999')->assertNotFound();
        $this->postJson('/api/v1/comentarios/99999999999999999999/reportes', ['motivo' => 'spam'])->assertNotFound();
        $this->getJson('/api/v1/publicaciones?page=9223372036854775807')->assertUnprocessable();
    }

    public function test_publications_require_a_resident_token(): void
    {
        $this->app['auth']->forgetGuards();
        $this->withoutToken()->getJson('/api/v1/publicaciones')->assertUnauthorized();

        $this->actingAsResident(User::factory()->create());
        $this->getJson('/api/v1/publicaciones')->assertForbidden();
    }
}
