<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\Reclamo;
use App\Models\User;
use App\Models\Villa;
use App\Services\GestionVinculos;
use App\Services\RegistrarPago;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** HU-US-13, HU-US-14 · RF-US-17, RF-US-21 · RNF-01, RNF-03. Today is 2026-11-10. */
class GestionVinculosTest extends PagosTestCase
{
    private Villa $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->second = $this->villaFor($this->resident, '2');
    }

    public function test_unlinking_a_villa_rejects_its_open_claims_and_payments_and_keeps_the_owner_active(): void
    {
        $open = $this->reclamo($this->villa, Reclamo::EN_PROGRESO);
        $new = $this->reclamo($this->villa, Reclamo::NUEVO);
        $done = $this->reclamo($this->villa, Reclamo::RESUELTO);
        $elsewhere = $this->reclamo($this->second, Reclamo::NUEVO);
        $late = $this->cargo('2026-10');
        $current = $this->cargo('2026-11');
        $payment = $this->payment($this->villa, [$late->id, $current->id]);
        $unrelated = $this->payment($this->second, [$this->cargo('2026-11', ['villa_id' => $this->second->id])->id]);

        $this->service()->desvincularVilla($this->admin, $this->villa, 'Venta de la villa');

        $this->assertNotNull(DB::table('villa_ownerships')->where('villa_id', $this->villa->id)->value('ended_at'));
        $this->assertFalse($this->villa->activeOwnerships()->exists());
        foreach ([$open, $new] as $claim) {
            $this->assertSame(Reclamo::RECHAZADO, $claim->refresh()->estado);
            $this->assertDatabaseHas('eventos_reclamo', ['reclamo_id' => $claim->id, 'estado' => Reclamo::RECHAZADO, 'detalle' => 'Villa desvinculada']);
        }
        $this->assertSame([Reclamo::RESUELTO, Reclamo::NUEVO], [$done->refresh()->estado, $elsewhere->refresh()->estado]);
        $this->assertSame([Pago::RECHAZADO, 'Villa desvinculada'], [$payment->refresh()->estado, $payment->motivo]);
        $this->assertSame([Cargo::VENCIDA, Cargo::PENDIENTE], [$late->refresh()->estado, $current->refresh()->estado]);
        $this->assertSame(Pago::EN_REVISION, $unrelated->refresh()->estado);
        $this->assertDatabaseHas('bitacora', ['accion' => 'villa.desvinculada', 'objeto_tipo' => 'villa', 'objeto_id' => $this->villa->id, 'actor_id' => $this->admin->id]);
        $this->assertStringContainsString('Venta de la villa', DB::table('bitacora')->where('accion', 'villa.desvinculada')->value('valor_nuevo'));

        $this->assertNull($this->resident->refresh()->deactivated_at);
        $this->actingAsResident($this->resident);
        $this->getJson('/api/v1/villas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->second->id);
    }

    public function test_unlinking_the_last_villa_deactivates_the_account_and_revokes_every_device(): void
    {
        $this->service()->desvincularVilla($this->admin, $this->second, 'Venta de la villa');
        $this->assertNull($this->resident->refresh()->deactivated_at);
        $this->resident->createToken('phone', ['resident-mobile']);
        $this->resident->createToken('tablet', ['resident-mobile']);

        $this->service()->desvincularVilla($this->admin, $this->villa, 'Venta de la villa');

        $this->assertNotNull($this->resident->refresh()->deactivated_at);
        $this->assertSame(0, $this->resident->tokens()->count());
        $this->assertDatabaseHas('bitacora', ['accion' => 'cuenta.desactivada', 'objeto_id' => $this->resident->id]);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['identifier' => $this->resident->email, 'password' => 'password', 'device_name' => 'x'])->assertStatus(403);
    }

    public function test_deactivating_an_account_unlinks_all_its_villas_with_the_account_reason(): void
    {
        $claim = $this->reclamo($this->second, Reclamo::EN_ESPERA);
        $payment = $this->payment($this->villa, [$this->cargo('2026-11')->id]);
        $this->resident->createToken('phone', ['resident-mobile']);
        $bystander = User::factory()->create();
        $other = $this->villaFor($bystander, '9');

        $this->service()->desactivarCuenta($this->admin, $this->resident, 'Fallecimiento del titular');

        $this->assertNotNull($this->resident->refresh()->deactivated_at);
        $this->assertSame(0, $this->resident->tokens()->count());
        $this->assertSame(0, DB::table('villa_ownerships')->where('user_id', $this->resident->id)->whereNull('ended_at')->count());
        $this->assertDatabaseHas('eventos_reclamo', ['reclamo_id' => $claim->id, 'estado' => Reclamo::RECHAZADO, 'detalle' => 'Cuenta desactivada']);
        $this->assertSame('Cuenta desactivada', $payment->refresh()->motivo);
        $this->assertStringContainsString('Fallecimiento del titular', DB::table('bitacora')->where('accion', 'cuenta.desactivada')->value('valor_nuevo'));
        $this->assertTrue($other->activeOwnerships()->exists());
        $this->assertNull($bystander->refresh()->deactivated_at);
    }

    public function test_a_new_owner_starts_clean_after_the_villa_is_unlinked(): void
    {
        $this->cargo('2026-10');
        $this->service()->desvincularVilla($this->admin, $this->villa, 'Venta de la villa');
        $this->travel(1)->minute();
        $buyer = User::factory()->create();
        DB::table('villa_ownerships')->insert(['villa_id' => $this->villa->id, 'user_id' => $buyer->id, 'started_at' => now()]);

        $this->actingAsResident($buyer);

        $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->assertOk()->assertJsonPath('data.cargos', []);
    }

    public function test_a_reason_is_required_and_the_target_must_be_valid(): void
    {
        $unowned = Villa::query()->create(['stage' => '01', 'block' => '02', 'number' => '1']);

        foreach ([
            ['motivo', fn () => $this->service()->desvincularVilla($this->admin, $this->villa, '  ')],
            ['motivo', fn () => $this->service()->desactivarCuenta($this->admin, $this->resident, '')],
            ['motivo', fn () => $this->service()->desvincularVilla($this->admin, $this->villa, str_repeat('a', 1001))],
            ['villa', fn () => $this->service()->desvincularVilla($this->admin, $unowned, 'Venta')],
            ['cuenta', fn () => $this->service()->desactivarCuenta($this->admin, $this->admin, 'Prueba')],
        ] as [$field, $action]) {
            try {
                $action();
                $this->fail("Expected an error on {$field}.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
        $this->assertSame(2, DB::table('villa_ownerships')->whereNull('ended_at')->count());
        $this->assertDatabaseCount('bitacora', 0);

        $this->service()->desactivarCuenta($this->admin, $this->resident, 'Motivo');
        try {
            $this->service()->desactivarCuenta($this->admin, $this->resident, 'Otra vez');
            $this->fail('A deactivated account was deactivated again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cuenta', $exception->errors());
        }
    }

    public function test_only_an_administrator_can_unlink_or_deactivate(): void
    {
        $accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $accountant->id, 'role' => 'accountant']);

        foreach ([$this->resident, $accountant] as $user) {
            foreach ([
                fn () => $this->service()->desvincularVilla($user, $this->villa, 'Venta'),
                fn () => $this->service()->desactivarCuenta($user, $this->resident, 'Motivo'),
            ] as $action) {
                try {
                    $action();
                    $this->fail('Management was allowed.');
                } catch (AuthorizationException) {
                    $this->assertNull($this->resident->refresh()->deactivated_at);
                }
            }
        }
        $this->assertSame(2, DB::table('villa_ownerships')->whereNull('ended_at')->count());
        $this->assertDatabaseCount('bitacora', 0);
    }

    private function service(): GestionVinculos
    {
        return app(GestionVinculos::class);
    }

    private function reclamo(Villa $villa, string $estado): Reclamo
    {
        return Reclamo::query()->create([
            'user_id' => $this->resident->id, 'villa_id' => $villa->id,
            'categoria_id' => DB::table('categorias_reclamo')->where('clave', 'agua')->value('id'),
            'asunto' => 'Fuga de agua', 'descripcion' => 'Sale agua.', 'en_area_comun' => false,
            'estado' => $estado, 'plazo_horas' => 24, 'vence_en' => now()->addHours(24), 'creado_en' => now(),
        ]);
    }

    /** @param array<int, int> $charges */
    private function payment(Villa $villa, array $charges): Pago
    {
        return app(RegistrarPago::class)($this->resident, $villa->id, 'deposito', $charges, UploadedFile::fake()->image('r'.$charges[0].'.png', 20, 21 + $charges[0]));
    }
}
