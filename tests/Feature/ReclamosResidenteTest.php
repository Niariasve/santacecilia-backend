<?php

namespace Tests\Feature;

use App\Models\Reclamo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReclamosResidenteTest extends ReclamosTestCase
{
    public function test_the_options_show_active_categories_and_office_hours(): void
    {
        DB::table('categorias_reclamo')->where('clave', 'pagos')->update(['activa' => false]);

        $response = $this->getJson('/api/v1/categorias-reclamo')->assertOk()
            ->assertJsonPath('horario_atencion', 'Atención: lun a vie, 08:00 – 17:00. Las urgencias se atienden todos los días.');

        $this->assertSame(['agua', 'alumbrado', 'areas_verdes', 'convivencia', 'infraestructura'], collect($response->json('data'))->pluck('clave')->sort()->values()->all());
        $this->assertSame(
            ['id' => $this->agua, 'nombre' => 'Agua', 'descripcion' => 'Fugas, presión y cisterna', 'clave' => 'agua', 'plazo_horas' => 24],
            collect($response->json('data'))->firstWhere('clave', 'agua'),
        );
    }

    public function test_a_claim_is_created_with_number_deadline_photos_and_audit(): void
    {
        $data = $this->post('/api/v1/reclamos', $this->data(['fotos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]]), ['Accept' => 'application/json'])
            ->assertCreated()->json('data');

        $this->assertSame(['Nuevo', 24, false, null], [$data['estado'], $data['plazo_horas'], $data['en_pausa'], $data['calificacion'] ?? null]);
        $this->assertSame(now()->addHours(24)->toIso8601String(), $data['vence_en']);
        $this->assertCount(2, $data['fotos']);
        $this->assertSame([['estado' => 'Nuevo', 'fecha' => now()->toIso8601String(), 'detalle' => null]], $data['seguimiento']);
        $this->assertCount(2, Storage::disk('local')->allFiles('reclamos'));
        $this->assertDatabaseHas('bitacora', ['accion' => 'reclamo.creado', 'objeto_id' => $data['numero'], 'actor_id' => $this->resident->id]);
    }

    public function test_invalid_claims_are_refused_with_nothing_stored(): void
    {
        DB::table('categorias_reclamo')->where('clave', 'pagos')->update(['activa' => false]);
        $inactive = DB::table('categorias_reclamo')->where('clave', 'pagos')->value('id');
        $photo = UploadedFile::fake()->image('a.jpg');
        $invalid = [
            'asunto' => ['asunto' => str_repeat('a', 81)],
            'descripcion' => ['descripcion' => str_repeat('a', 1001)],
            'categoria_id' => ['categoria_id' => $inactive],
            'referencia' => ['en_area_comun' => true],
            'fotos' => ['fotos' => [$photo, $photo, $photo, $photo]],
            'fotos.0' => ['fotos' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]],
        ];

        foreach ($invalid as $field => $overrides) {
            $this->post('/api/v1/reclamos', $this->data($overrides), ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('reclamos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_common_area_keeps_its_reference_and_a_villa_claim_drops_it(): void
    {
        $this->postJson('/api/v1/reclamos', $this->data(['en_area_comun' => true, 'referencia' => 'Parque central']))
            ->assertCreated()->assertJsonPath('data.referencia', 'Parque central');
        $this->postJson('/api/v1/reclamos', $this->data(['referencia' => 'Sobra']))->assertCreated()->assertJsonPath('data.referencia', null);
    }

    public function test_a_claim_cannot_be_created_for_someone_elses_villa(): void
    {
        $foreign = $this->villaFor(User::factory()->create(), '2');

        $this->postJson('/api/v1/reclamos', $this->data(['villa_id' => $foreign->id]))->assertUnprocessable()->assertJsonValidationErrors('villa_id');
        $this->getJson("/api/v1/reclamos?villa_id={$foreign->id}")->assertUnprocessable();
        $this->assertDatabaseCount('reclamos', 0);
    }

    public function test_the_list_holds_only_own_claims_of_the_villa_newest_first(): void
    {
        $old = $this->reclamo(['creado_en' => now()->subDay()]);
        $new = $this->reclamo();
        $second = $this->villaFor($this->resident, '2');
        $this->reclamo(['villa_id' => $second->id]);
        $this->reclamo(['user_id' => User::factory()->create()->id]);

        $response = $this->getJson("/api/v1/reclamos?villa_id={$this->villa->id}")->assertOk();

        $this->assertSame([$new->id, $old->id], array_column($response->json('data'), 'numero'));
    }

    public function test_foreign_or_lost_claims_are_not_found(): void
    {
        $foreign = $this->reclamo(['user_id' => User::factory()->create()->id]);
        $lost = $this->villaFor($this->resident, '2');
        $formerly = $this->reclamo(['villa_id' => $lost->id]);
        DB::table('villa_ownerships')->where('villa_id', $lost->id)->update(['ended_at' => now()]);

        foreach ([$foreign, $formerly] as $claim) {
            $this->getJson("/api/v1/reclamos/{$claim->id}")->assertNotFound()->assertJsonPath('message', 'No encontramos este reclamo. Vuelve a tu lista de reclamos.');
            $this->postJson("/api/v1/reclamos/{$claim->id}/mensajes", ['texto' => 'Hola'])->assertNotFound();
            $this->postJson("/api/v1/reclamos/{$claim->id}/calificacion", ['estrellas' => 5])->assertNotFound();
        }
        $this->getJson('/api/v1/reclamos/99999999999999999999')->assertNotFound();
    }

    public function test_the_timeline_and_thread_never_name_the_staff(): void
    {
        $claim = $this->reclamo();
        $claim->update(['estado' => Reclamo::ASIGNADO]);
        $claim->registrarEvento($this->admin->id);
        DB::table('mensajes_reclamo')->insert(['reclamo_id' => $claim->id, 'user_id' => $this->admin->id, 'de_administracion' => true, 'texto' => 'Vamos hoy', 'creado_en' => now()]);

        $this->getJson("/api/v1/reclamos/{$claim->id}")->assertOk()->assertDontSee('Lucas')
            ->assertJsonPath('data.mensajes.0.autor', 'Administración')->assertJsonPath('data.seguimiento.1.estado', 'Asignado');
    }

    public function test_messages_are_added_until_the_claim_is_final(): void
    {
        $claim = $this->reclamo();
        $url = "/api/v1/reclamos/{$claim->id}/mensajes";

        $this->postJson($url, ['texto' => ' El poste sigue apagado '])->assertCreated()->assertJsonPath('data.mensajes.0.texto', 'El poste sigue apagado')->assertJsonPath('data.mensajes.0.autor', null);
        $this->postJson($url, ['texto' => str_repeat('a', 1001)])->assertUnprocessable();
        $claim->update(['estado' => Reclamo::RECHAZADO]);
        $this->postJson($url, ['texto' => 'Otra'])->assertUnprocessable()
            ->assertJsonPath('errors.texto.0', 'Este reclamo ya terminó. Si el problema sigue, crea un reclamo nuevo.');
        $this->assertDatabaseCount('mensajes_reclamo', 1);
        $this->assertDatabaseHas('bitacora', ['accion' => 'reclamo.mensaje', 'objeto_id' => $claim->id, 'actor_id' => $this->resident->id]);
    }

    public function test_only_a_resolved_claim_is_rated_once_and_the_note_stays_private(): void
    {
        $claim = $this->reclamo();
        $url = "/api/v1/reclamos/{$claim->id}/calificacion";
        $this->postJson($url, ['estrellas' => 5])->assertUnprocessable()->assertJsonValidationErrors('estrellas');

        $claim->update(['estado' => Reclamo::RESUELTO]);
        $this->postJson($url, ['estrellas' => 6])->assertUnprocessable();
        $this->postJson($url, ['estrellas' => 2, 'comentario' => str_repeat('a', 501)])->assertUnprocessable();
        $this->postJson($url, ['estrellas' => 2, 'comentario' => 'Tardaron mucho'])->assertOk()
            ->assertJsonPath('data.calificacion', 2)->assertJsonPath('data.vence_en', null)->assertDontSee('Tardaron');
        $this->postJson($url, ['estrellas' => 5])->assertUnprocessable();
        $this->assertDatabaseHas('reclamos', ['id' => $claim->id, 'calificacion' => 2, 'comentario_calificacion' => 'Tardaron mucho']);
        $this->assertSame(1, DB::table('bitacora')->where('accion', 'reclamo.calificado')->where('objeto_id', $claim->id)->count());
    }

    private function data(array $overrides = []): array
    {
        return [
            'villa_id' => $this->villa->id, 'categoria_id' => $this->agua, 'asunto' => 'Fuga', 'descripcion' => 'Sale agua.',
            'en_area_comun' => false, ...$overrides,
        ];
    }
}
