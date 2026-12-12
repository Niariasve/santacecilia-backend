<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\User;
use App\Services\GestionCobros;
use App\Services\RegistrarPago;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionCobrosTest extends PagosTestCase
{
    public function test_approving_marks_the_charges_paid_and_is_audited(): void
    {
        $charge = $this->cargo('2026-10');
        $payment = $this->payment([$charge->id]);

        $this->service()->aprobar($this->admin, $payment);

        $this->assertSame([Cargo::PAGADA, Pago::APROBADO], [$charge->refresh()->estado, $payment->refresh()->estado]);
        $this->assertNotNull($charge->pagado_en);
        $this->assertDatabaseHas('bitacora', ['accion' => 'pago.aprobado', 'objeto_id' => $payment->id]);
        $this->assertInvalid('pago', fn () => $this->service()->rechazar($this->admin, $payment, 'x'));
    }

    public function test_rejecting_needs_a_reason_and_returns_each_charge_by_its_date(): void
    {
        $late = $this->cargo('2026-10');
        $current = $this->cargo('2026-11');
        $payment = $this->payment([$late->id, $current->id]);

        $this->assertInvalid('motivo', fn () => $this->service()->rechazar($this->admin, $payment, ' '));
        $this->service()->rechazar($this->admin, $payment, 'Monto incompleto');

        $this->assertSame([Cargo::VENCIDA, Cargo::PENDIENTE], [$late->refresh()->estado, $current->refresh()->estado]);
        $this->getJson("/api/v1/pagos/{$payment->id}")->assertJsonPath('data.motivo', 'Monto incompleto');
    }

    public function test_the_same_owner_may_reuse_a_receipt_across_villas_only(): void
    {
        $second = $this->villaFor($this->resident, '2');
        $neighbour = User::factory()->create();
        $third = $this->villaFor($neighbour, '3');
        $image = UploadedFile::fake()->image('recibo.jpg');

        $this->payment([$this->cargo('2026-10')->id], image: $image);
        $this->payment([$this->cargo('2026-10', ['villa_id' => $second->id])->id], $second->id, image: $image);
        $this->assertSame([false, false], $this->service()->pendientes($this->admin)->pluck('comprobante_repetido')->all());

        $this->payment([$this->cargo('2026-10', ['villa_id' => $third->id])->id], $third->id, $neighbour, $image);

        $this->assertSame([true, true, true], $this->service()->pendientes($this->admin)->pluck('comprobante_repetido')->all());
    }

    public function test_special_fees_and_past_months_are_payable_oldest_first(): void
    {
        $this->cargo('2026-11');
        $this->service()->cuotaEspecial($this->admin, [$this->villa->id], 'Pintura del cerramiento', 4000, '2026-12-01');
        $this->service()->registrarMesPasado($this->admin, $this->villa->id, '2026-06', 8000);

        $data = $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->json('data.cargos');

        $this->assertSame(['Pintura del cerramiento', 'noviembre 2026', 'junio 2026'], array_column($data, 'concepto'));
        $this->assertSame('Vencida', $data[2]['estado']);
        $this->assertInvalid('periodo', fn () => $this->service()->registrarMesPasado($this->admin, $this->villa->id, '2026-06', 8000));
        $this->assertInvalid('periodo', fn () => $this->service()->registrarMesPasado($this->admin, $this->villa->id, '2026-11', 8000));
        $this->assertInvalid('vence_en', fn () => $this->service()->cuotaEspecial($this->admin, [$this->villa->id], 'x', 100, '2026-01-01'));
        $this->assertInvalid('valor', fn () => $this->service()->cuotaEspecial($this->admin, [$this->villa->id], 'x', 0, '2026-12-01'));
        $this->assertSame(3, Cargo::query()->count());
    }

    public function test_settings_values_and_accounts_are_configured_and_audited(): void
    {
        $account = ['banco' => 'Banco de prueba', 'tipo' => 'Corriente', 'numero' => '123', 'titular' => 'Ciudadela', 'ruc' => '0990000000001'];
        $this->service()->configurar($this->admin, ['alicuota_valor' => 9500, 'plazo_validacion_horas' => 24]);
        $this->service()->valorDeVilla($this->admin, $this->villa->id, 7000);
        $id = $this->service()->guardarCuenta($this->admin, $account);

        $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")
            ->assertJsonPath('data.proximo_cargo.valor', 7000)->assertJsonPath('data.plazo_validacion_horas', 24);
        $this->getJson('/api/v1/cuentas-bancarias')->assertJsonPath('data.0.id', $id);
        $this->service()->guardarCuenta($this->admin, ['activa' => false], $id);
        $this->getJson('/api/v1/cuentas-bancarias')->assertJsonPath('data', []);
        $this->service()->valorDeVilla($this->admin, $this->villa->id, null);
        $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->assertJsonPath('data.proximo_cargo.valor', 9500);
        $this->assertInvalid('dia_vencimiento', fn () => $this->service()->configurar($this->admin, ['dia_generacion' => 20]));
        $this->assertSame(5, DB::table('bitacora')->count());
    }

    public function test_a_sent_payment_keeps_the_deadline_it_was_sent_with(): void
    {
        $payment = $this->payment([$this->cargo('2026-10')->id]);

        $this->service()->configurar($this->admin, ['plazo_validacion_horas' => 72]);

        $this->getJson("/api/v1/pagos/{$payment->id}")->assertJsonPath('data.plazo_validacion_horas', 48);
    }

    public function test_the_portfolio_counts_unpaid_months_per_villa(): void
    {
        $clean = $this->villaFor(User::factory()->create(), '2');
        $this->cargo('2026-09');
        $this->cargo('2026-10');
        $this->cargo('2026-10', ['villa_id' => $clean->id, 'estado' => Cargo::PAGADA]);

        $this->assertSame(
            [[$this->villa->id, 2, 17000], [$clean->id, 0, 0]],
            $this->service()->cartera($this->admin)->map(fn (array $row) => [$row['villa_id'], $row['meses_pendientes'], $row['saldo']])->all(),
        );
        $this->assertSame([$clean->id], $this->service()->cartera($this->admin, 0)->pluck('villa_id')->all());
    }

    public function test_only_administrators_manage_charges(): void
    {
        $payment = $this->payment([$this->cargo('2026-10')->id]);
        DB::table('user_roles')->where('user_id', $this->admin->id)->update(['role' => 'accountant']);
        $before = DB::table('bitacora')->count();

        foreach ([$this->admin, $this->resident] as $user) {
            foreach ([
                fn () => $this->service()->aprobar($user, $payment),
                fn () => $this->service()->rechazar($user, $payment, 'x'),
                fn () => $this->service()->pendientes($user),
                fn () => $this->service()->cuotaEspecial($user, [], 'x', 1, '2027-01-01'),
                fn () => $this->service()->registrarMesPasado($user, 1, '2026-01', 1),
                fn () => $this->service()->configurar($user, []),
                fn () => $this->service()->valorDeVilla($user, 1, 1),
                fn () => $this->service()->guardarCuenta($user, []),
                fn () => $this->service()->cartera($user),
            ] as $action) {
                try {
                    $action();
                    $this->fail('Management was allowed.');
                } catch (AuthorizationException) {
                    $this->assertDatabaseCount('bitacora', $before);
                }
            }
        }
    }

    private function payment(array $charges, ?int $villa = null, ?User $user = null, ?UploadedFile $image = null): Pago
    {
        return app(RegistrarPago::class)(
            $user ?? $this->resident,
            $villa ?? $this->villa->id,
            'deposito',
            $charges,
            $image ?? UploadedFile::fake()->image('r.png', 20, 20),
        );
    }

    private function service(): GestionCobros
    {
        return app(GestionCobros::class);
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
