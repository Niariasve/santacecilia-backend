<?php

namespace Tests\Feature;

use App\Models\CategoriaReclamo;
use App\Models\Reclamo;
use App\Services\GestionReclamos;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GestionReclamosTest extends ReclamosTestCase
{
    public function test_opening_assigns_a_new_claim_only_once(): void
    {
        $claim = $this->reclamo();

        $this->service()->abrir($this->admin, $claim);
        $this->service()->abrir($this->admin, $claim);

        $this->assertSame(Reclamo::ASIGNADO, $claim->refresh()->estado);
        $this->assertSame(2, DB::table('eventos_reclamo')->count());
        $this->assertSame(1, DB::table('bitacora')->where('accion', 'reclamo.asignado')->count());
    }

    public function test_the_deadline_stops_while_waiting_and_resumes(): void
    {
        $claim = $this->reclamo(['estado' => Reclamo::ASIGNADO]);
        $due = $claim->vence_en;

        $this->assertInvalid('motivo', fn () => $this->service()->ponerEnEspera($this->admin, $claim, ' '));
        $this->service()->ponerEnEspera($this->admin, $claim, 'Falta material');
        $this->getJson("/api/v1/reclamos/{$claim->id}")->assertJsonPath('data.en_pausa', true)->assertJsonPath('data.vence_en', null)
            ->assertJsonPath('data.seguimiento.1.detalle', 'Falta material');

        $this->travel(10)->hours();
        $this->service()->ponerEnProgreso($this->admin, $claim);

        $claim->refresh();
        $this->assertNull($claim->pausado_en);
        $this->assertTrue($claim->vence_en->equalTo($due->addHours(10)));
    }

    public function test_resolving_needs_evidence_and_a_response_and_is_final(): void
    {
        $claim = $this->reclamo(['estado' => Reclamo::EN_PROGRESO]);
        $photo = UploadedFile::fake()->image('evidencia.jpg');

        $this->assertInvalid('respuesta', fn () => $this->service()->resolver($this->admin, $claim, '', $photo));
        $this->assertInvalid('evidencia', fn () => $this->service()->resolver($this->admin, $claim, 'Listo', UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->service()->resolver($this->admin, $claim, 'Cambiamos la válvula', $photo);

        $claim->refresh();
        $this->assertSame(Reclamo::RESUELTO, $claim->estado);
        Storage::disk('local')->assertExists($claim->ruta_evidencia);
        foreach ([
            fn () => $this->service()->ponerEnProgreso($this->admin, $claim),
            fn () => $this->service()->ponerEnEspera($this->admin, $claim, 'x'),
            fn () => $this->service()->rechazar($this->admin, $claim, 'x'),
        ] as $action) {
            $this->assertInvalid('estado', $action);
        }
        $this->assertInvalid('texto', fn () => $this->service()->responder($this->admin, $claim, 'Tarde'));
    }

    public function test_states_cannot_be_skipped(): void
    {
        $new = $this->reclamo();
        $waiting = $this->reclamo(['estado' => Reclamo::EN_ESPERA, 'pausado_en' => now()]);

        $this->assertInvalid('estado', fn () => $this->service()->ponerEnProgreso($this->admin, $new));
        $this->assertInvalid('estado', fn () => $this->service()->ponerEnEspera($this->admin, $new, 'x'));
        $this->assertInvalid('estado', fn () => $this->service()->resolver($this->admin, $waiting, 'x', UploadedFile::fake()->image('a.jpg')));
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->service()->rechazar($this->admin, $waiting, 'No corresponde');
        $this->assertSame([Reclamo::RECHAZADO, null], [$waiting->refresh()->estado, $waiting->pausado_en]);
    }

    public function test_priority_and_replies_are_recorded(): void
    {
        $claim = $this->reclamo();

        $this->service()->priorizar($this->admin, $claim, 'urgente');
        $this->assertInvalid('prioridad', fn () => $this->service()->priorizar($this->admin, $claim, 'maxima'));
        $this->service()->responder($this->admin, $claim, 'Vamos hoy');

        $this->assertSame('urgente', $claim->refresh()->prioridad);
        $this->assertDatabaseHas('mensajes_reclamo', ['reclamo_id' => $claim->id, 'de_administracion' => true, 'texto' => 'Vamos hoy']);
        $this->assertSame(2, DB::table('bitacora')->whereIn('accion', ['reclamo.priorizado', 'reclamo.respondido'])->count());
    }

    public function test_the_inbox_filters_by_state_priority_category_date_and_overdue(): void
    {
        $overdue = $this->reclamo(['vence_en' => now()->subHour(), 'prioridad' => 'alta']);
        $recent = $this->reclamo();
        $paused = $this->reclamo(['estado' => Reclamo::EN_ESPERA, 'vence_en' => now()->subHour(), 'pausado_en' => now()->subHours(2)]);
        $old = $this->reclamo(['creado_en' => now()->subMonth(), 'estado' => Reclamo::RECHAZADO, 'vence_en' => now()->subDay()]);
        $ids = fn (array $filters): array => $this->service()->bandeja($this->admin, $filters)->pluck('id')->sort()->values()->all();

        $this->assertSame([$overdue->id], $ids(['vencidos' => true]));
        $this->assertSame([$overdue->id], $ids(['prioridad' => 'alta']));
        $this->assertSame([$paused->id], $ids(['estado' => Reclamo::EN_ESPERA]));
        $this->assertSame([$old->id], $ids(['hasta' => now()->subWeek()->toDateString()]));
        $this->assertSame([$overdue->id, $recent->id, $paused->id], $ids(['desde' => now()->subWeek()->toDateString(), 'categoria_id' => $this->agua]));
    }

    public function test_the_inbox_reads_query_string_values_and_local_days(): void
    {
        $this->reclamo(['vence_en' => now()->subHour()]);
        $this->reclamo();
        $lateEvening = $this->reclamo(['creado_en' => '2026-01-02 03:00:00']);

        $this->assertCount(3, $this->service()->bandeja($this->admin, ['vencidos' => 'false']));
        $this->assertSame([$lateEvening->id], $this->service()->bandeja($this->admin, ['desde' => '2026-01-01', 'hasta' => '2026-01-01'])->pluck('id')->all());
        $this->assertInvalid('desde', fn () => $this->service()->bandeja($this->admin, ['desde' => 'ayer mismo no']));
        $this->assertInvalid('estado', fn () => $this->service()->bandeja($this->admin, ['estado' => 'Cerrado']));
    }

    public function test_a_category_can_be_changed_partially_and_names_do_not_repeat_by_case(): void
    {
        $agua = CategoriaReclamo::query()->findOrFail($this->agua);

        $this->service()->actualizarCategoria($this->admin, $agua, ['activa' => false]);
        $this->service()->actualizarCategoria($this->admin, $agua, ['plazo_horas' => 12]);

        $this->assertSame(['Agua', 12, false], [$agua->refresh()->nombre, $agua->plazo_horas, $agua->activa]);
        $this->assertInvalid('nombre', fn () => $this->service()->crearCategoria($this->admin, ['nombre' => 'AGUA', 'plazo_horas' => 1]));
    }

    public function test_categories_are_managed_without_touching_existing_claims(): void
    {
        $claim = $this->reclamo();
        $new = $this->service()->crearCategoria($this->admin, ['nombre' => 'Seguridad', 'plazo_horas' => 48]);
        $agua = CategoriaReclamo::query()->findOrFail($this->agua);

        $this->service()->actualizarCategoria($this->admin, $agua, ['nombre' => 'Agua', 'plazo_horas' => 12, 'activa' => false]);
        $this->assertSame(24, $claim->refresh()->plazo_horas);
        $names = array_column($this->getJson('/api/v1/categorias-reclamo')->json('data'), 'nombre');
        $this->assertContains('Seguridad', $names);
        $this->assertNotContains('Agua', $names);

        $this->assertInvalid('categoria', fn () => $this->service()->eliminarCategoria($this->admin, $agua));
        $this->service()->eliminarCategoria($this->admin, $new);
        $this->assertDatabaseMissing('categorias_reclamo', ['id' => $new->id]);
        $this->assertInvalid('nombre', fn () => $this->service()->crearCategoria($this->admin, ['nombre' => 'Agua', 'plazo_horas' => 1]));
        $this->assertInvalid('plazo_horas', fn () => $this->service()->crearCategoria($this->admin, ['nombre' => 'Otra', 'plazo_horas' => 0]));
    }

    public function test_the_office_hours_can_be_changed(): void
    {
        $this->service()->definirHorario($this->admin, 'Lun a sáb, 09:00 – 13:00.');

        $this->getJson('/api/v1/categorias-reclamo')->assertJsonPath('horario_atencion', 'Lun a sáb, 09:00 – 13:00.');
        $this->assertDatabaseHas('bitacora', ['accion' => 'configuracion.cambiada']);
    }

    public function test_only_administrators_manage_claims(): void
    {
        DB::table('user_roles')->where('user_id', $this->admin->id)->update(['role' => 'accountant']);
        $claim = $this->reclamo();
        $category = CategoriaReclamo::query()->findOrFail($this->agua);

        foreach ([$this->admin, $this->resident] as $user) {
            foreach ([
                fn () => $this->service()->abrir($user, $claim),
                fn () => $this->service()->priorizar($user, $claim, 'alta'),
                fn () => $this->service()->ponerEnProgreso($user, $claim),
                fn () => $this->service()->ponerEnEspera($user, $claim, 'x'),
                fn () => $this->service()->resolver($user, $claim, 'x', UploadedFile::fake()->image('a.jpg')),
                fn () => $this->service()->rechazar($user, $claim, 'x'),
                fn () => $this->service()->responder($user, $claim, 'x'),
                fn () => $this->service()->bandeja($user),
                fn () => $this->service()->crearCategoria($user, []),
                fn () => $this->service()->actualizarCategoria($user, $category, []),
                fn () => $this->service()->eliminarCategoria($user, $category),
                fn () => $this->service()->definirHorario($user, 'x'),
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

    private function service(): GestionReclamos
    {
        return app(GestionReclamos::class);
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
