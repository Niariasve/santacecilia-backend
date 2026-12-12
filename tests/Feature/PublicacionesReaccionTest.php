<?php

namespace Tests\Feature;

use App\Models\Villa;
use Illuminate\Support\Facades\DB;

class PublicacionesReaccionTest extends PublicacionesTestCase
{
    public function test_a_resident_has_one_reaction_that_can_change_and_be_removed(): void
    {
        $url = "/api/v1/publicaciones/{$this->publicacion()->id}/reaccion";

        $this->putJson($url, ['reaccion' => 'me_gusta'])->assertOk()->assertJsonPath('data.mi_reaccion', 'me_gusta')->assertJsonPath('data.reacciones.me_gusta', 1);
        $this->putJson($url, ['reaccion' => 'util'])->assertOk()->assertJsonPath('data.reacciones', ['me_gusta' => 0, 'util' => 1]);
        $this->deleteJson($url)->assertOk()->assertJsonPath('data.mi_reaccion', null)->assertJsonPath('data.reacciones.util', 0);
        $this->putJson($url, ['reaccion' => 'enojo'])->assertUnprocessable()->assertJsonValidationErrors('reaccion');
    }

    public function test_enterado_is_kept_per_person_and_counted_per_villa(): void
    {
        $publication = $this->publicacion(['pide_enterado' => true]);
        $url = "/api/v1/publicaciones/{$publication->id}/enterado";
        $second = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '2']);
        DB::table('villa_ownerships')->insert(['villa_id' => $second->id, 'user_id' => $this->resident->id, 'started_at' => now()]);
        $neighbour = $this->resident('Luis Vera', '3');

        $confirmedAt = now()->toIso8601String();
        $this->postJson($url)->assertOk()->assertJsonPath('data.confirmado_en', $confirmedAt)->assertJsonPath('data.villas_confirmadas', 2);
        $this->travel(5)->minutes();
        $this->postJson($url)->assertOk()->assertJsonPath('data.confirmado_en', $confirmedAt)->assertJsonPath('data.mi_reaccion', null);

        $this->actingAsResident($neighbour);
        $this->postJson($url)->assertOk()->assertJsonPath('data.villas_confirmadas', 3)->assertJsonPath('data.total_villas', 3);
        $this->assertDatabaseCount('enterados', 2);
    }

    public function test_enterado_is_refused_when_not_requested(): void
    {
        $this->postJson("/api/v1/publicaciones/{$this->publicacion()->id}/enterado")->assertUnprocessable()
            ->assertJsonPath('errors.enterado.0', 'Esta publicación no pide confirmación.');
    }

    public function test_an_unavailable_publication_takes_no_reaction_or_enterado(): void
    {
        $id = $this->publicacion(['retirada_en' => now(), 'pide_enterado' => true])->id;

        $this->putJson("/api/v1/publicaciones/{$id}/reaccion", ['reaccion' => 'util'])->assertNotFound();
        $this->deleteJson("/api/v1/publicaciones/{$id}/reaccion")->assertNotFound();
        $this->postJson("/api/v1/publicaciones/{$id}/enterado")->assertNotFound();
        $this->assertDatabaseCount('reacciones', 0);
        $this->assertDatabaseCount('enterados', 0);
    }
}
