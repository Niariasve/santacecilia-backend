<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notificaciones;
use Illuminate\Support\Facades\DB;

/** HU-NT-03 · RF-NT-04 · RNF-01. */
class NotificacionesResidenteTest extends ReclamosTestCase
{
    public function test_the_center_lists_only_own_notifications_newest_first_with_the_villa(): void
    {
        $other = User::factory()->create();
        $this->avisar($this->resident, 'pago', 'Pago aprobado', villaId: $this->villa->id, tipo: 'pago', id: 7);
        $this->travel(5)->minutes();
        $this->avisar($this->resident, 'reclamo', 'Tu reclamo está en progreso', tipo: 'reclamo', id: 3);
        $this->avisar($other, 'pago', 'Aviso ajeno');

        $this->getJson('/api/v1/notificaciones')->assertOk()
            ->assertJsonPath('meta', ['pagina' => 1, 'ultima_pagina' => 1, 'total' => 2, 'no_leidas' => 2])
            ->assertJsonPath('data.0.titulo', 'Tu reclamo está en progreso')
            ->assertJsonPath('data.0.categoria', 'reclamo')
            ->assertJsonPath('data.0.destino', ['tipo' => 'reclamo', 'id' => 3])
            ->assertJsonPath('data.0.villa', null)
            ->assertJsonPath('data.0.leida', false)
            ->assertJsonPath('data.1.villa', ['id' => $this->villa->id, 'stage' => '01', 'block' => '01', 'number' => '1'])
            ->assertJsonMissing(['titulo' => 'Aviso ajeno']);
    }

    public function test_the_list_can_be_filtered_by_category_and_unread(): void
    {
        $this->avisar($this->resident, 'pago', 'Pago aprobado');
        $reclamo = $this->avisar($this->resident, 'reclamo', 'Reclamo resuelto');
        $this->avisar($this->resident, 'reclamo', 'Reclamo en espera');
        $this->postJson("/api/v1/notificaciones/{$reclamo}/leida")->assertOk();

        $this->getJson('/api/v1/notificaciones?categoria=reclamo')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.no_leidas', 3 - 1);
        $this->getJson('/api/v1/notificaciones?solo_no_leidas=1')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/notificaciones?categoria=reclamo&solo_no_leidas=1')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.titulo', 'Reclamo en espera');
        $this->getJson('/api/v1/notificaciones?categoria=otra')->assertUnprocessable()->assertJsonValidationErrors('categoria');
    }

    public function test_opening_a_notification_marks_it_read_once_and_only_for_its_owner(): void
    {
        $id = $this->avisar($this->resident, 'pago', 'Pago aprobado');
        $foreign = $this->avisar(User::factory()->create(), 'pago', 'Aviso ajeno');

        $this->postJson("/api/v1/notificaciones/{$id}/leida")->assertOk()->assertJsonPath('data.leida', true);
        $first = DB::table('notificaciones')->where('id', $id)->value('leida_en');
        $this->travel(1)->hour();
        $this->postJson("/api/v1/notificaciones/{$id}/leida")->assertOk();

        $this->assertSame($first, DB::table('notificaciones')->where('id', $id)->value('leida_en'));
        $this->postJson("/api/v1/notificaciones/{$foreign}/leida")->assertNotFound();
        $this->assertNull(DB::table('notificaciones')->where('id', $foreign)->value('leida_en'));
    }

    public function test_marking_all_as_read_resets_the_counter_without_touching_others(): void
    {
        $foreign = $this->avisar(User::factory()->create(), 'pago', 'Aviso ajeno');
        foreach (range(1, 4) as $n) {
            $this->avisar($this->resident, 'publicacion', "Aviso {$n}");
        }

        $this->postJson('/api/v1/notificaciones/leidas')->assertOk()->assertJsonPath('data.no_leidas', 0);

        $this->getJson('/api/v1/notificaciones')->assertJsonPath('meta.no_leidas', 0)->assertJsonPath('meta.total', 4);
        $this->assertNull(DB::table('notificaciones')->where('id', $foreign)->value('leida_en'));
    }

    public function test_the_list_is_paginated_by_twenty(): void
    {
        foreach (range(1, 21) as $n) {
            $this->avisar($this->resident, 'publicacion', "Aviso {$n}");
        }

        $this->getJson('/api/v1/notificaciones')->assertJsonCount(20, 'data')->assertJsonPath('meta.ultima_pagina', 2);
        $this->getJson('/api/v1/notificaciones?page=2')->assertJsonCount(1, 'data')->assertJsonPath('meta.pagina', 2);
        $this->getJson('/api/v1/notificaciones?page=0')->assertUnprocessable();
    }

    public function test_the_center_requires_a_resident_token(): void
    {
        $this->app['auth']->forgetGuards();
        $this->withoutToken();

        $this->getJson('/api/v1/notificaciones')->assertUnauthorized();
        $this->postJson('/api/v1/notificaciones/1/leida')->assertUnauthorized();
        $this->postJson('/api/v1/notificaciones/leidas')->assertUnauthorized();
    }

    private function avisar(User $user, string $categoria, string $titulo, ?int $villaId = null, ?string $tipo = null, ?int $id = null): int
    {
        app(Notificaciones::class)->avisar($user->id, $categoria, $titulo, 'Mensaje de prueba.', $villaId, $tipo, $id);

        return (int) DB::table('notificaciones')->where('user_id', $user->id)->max('id');
    }
}
