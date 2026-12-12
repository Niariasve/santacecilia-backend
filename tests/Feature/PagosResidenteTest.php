<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PagosResidenteTest extends PagosTestCase
{
    public function test_the_account_shows_charges_balance_in_review_and_estimated_next_charge(): void
    {
        $this->cargo('2026-08', ['estado' => Cargo::PAGADA]);
        $review = $this->cargo('2026-09', ['estado' => Cargo::EN_REVISION]);
        $late = $this->cargo('2026-10');
        $current = $this->cargo('2026-11');

        $data = $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->assertOk()->json('data');

        $this->assertSame([25500, 8500, 48], [$data['saldo_pendiente'], $data['en_revision'], $data['plazo_validacion_horas']]);
        $this->assertSame([$current->id, $late->id, $review->id], array_slice(array_column($data['cargos'], 'id'), 0, 3));
        $this->assertSame(['Pendiente', 'Vencida'], [$data['cargos'][0]['estado'], $data['cargos'][1]['estado']]);
        $this->assertSame('noviembre 2026', $data['cargos'][0]['concepto']);
        $this->assertSame(['periodo' => '2026-12-01', 'valor' => 8500, 'se_genera_en' => '2026-12-01T05:00:00+00:00', 'vence_en' => '2026-12-16T04:59:59+00:00', 'estimado' => true], $data['proximo_cargo']);
    }

    public function test_a_new_owner_does_not_see_what_predates_the_previous_owners_exit(): void
    {
        $old = $this->cargo('2026-09');
        DB::table('villa_ownerships')->insert(['villa_id' => $this->villa->id, 'user_id' => User::factory()->create()->id, 'started_at' => '2026-01-01', 'ended_at' => '2026-10-15']);
        $new = $this->cargo('2026-11');

        $ids = array_column($this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->json('data.cargos'), 'id');

        $this->assertSame([$new->id], $ids);
        $this->pay([$old->id])->assertUnprocessable();
    }

    public function test_foreign_villas_are_not_readable_or_payable(): void
    {
        $foreign = $this->villaFor(User::factory()->create(), '2');

        $this->getJson("/api/v1/villas/{$foreign->id}/estado-cuenta")->assertNotFound();
        $this->pay([1], ['villa_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('villa_id');
    }

    public function test_only_active_bank_accounts_are_listed(): void
    {
        $account = ['banco' => 'Banco de prueba', 'tipo' => 'Ahorros', 'numero' => '000111', 'titular' => 'Ciudadela', 'ruc' => '0990000000001'];
        DB::table('cuentas_bancarias')->insert([$account + ['activa' => true], [...$account, 'numero' => '222', 'activa' => false]]);

        $this->getJson('/api/v1/cuentas-bancarias')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.numero', '000111');
    }

    public function test_a_payment_covers_the_oldest_charges_and_puts_them_in_review(): void
    {
        $first = $this->cargo('2026-09');
        $second = $this->cargo('2026-10');
        $third = $this->cargo('2026-11');

        $data = $this->pay([$second->id, $first->id])->assertCreated()->json('data');

        $this->assertSame(['En revisión', 'transferencia', 17000, 48], [$data['estado'], $data['tipo'], $data['total'], $data['plazo_validacion_horas']]);
        $this->assertSame([$first->id, $second->id], array_column($data['cargos'], 'id'));
        $this->assertSame(['En revisión', 'En revisión', 'Pendiente'], [$first->refresh()->estado, $second->refresh()->estado, $third->refresh()->estado]);
        $this->assertCount(1, Storage::disk('local')->allFiles('comprobantes'));
        $this->assertDatabaseHas('bitacora', ['accion' => 'pago.registrado', 'objeto_id' => $data['id']]);
        $this->getJson("/api/v1/pagos/{$data['id']}")->assertOk()->assertJsonPath('data.comprobante', fn (string $url) => str_contains($url, 'expiration='));
    }

    public function test_skipping_an_older_or_paying_an_unpayable_charge_is_refused(): void
    {
        $this->cargo('2026-09');
        $newer = $this->cargo('2026-10');
        $paid = $this->cargo('2026-08', ['estado' => Cargo::PAGADA]);

        foreach ([[$newer->id], [$paid->id], [999]] as $ids) {
            $this->pay($ids)->assertUnprocessable()->assertJsonValidationErrors('cargos');
        }
        $this->pay([])->assertUnprocessable();
        $this->pay(range(1, 61))->assertJsonPath('errors.cargos.0', 'Marca hasta 60 cargos por pago.');
        $this->pay([$newer->id], ['comprobante' => null])->assertUnprocessable()->assertJsonPath('errors.comprobante.0', 'Sube la foto del comprobante.');
        $this->pay([$newer->id], ['tipo' => 'efectivo'])->assertUnprocessable();
        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_another_residents_payment_is_not_found(): void
    {
        $charge = $this->cargo('2026-10');
        $id = $this->pay([$charge->id])->json('data.id');
        $neighbour = User::factory()->create();
        $this->villaFor($neighbour, '2');
        $this->actingAsResident($neighbour);

        $this->getJson("/api/v1/pagos/{$id}")->assertNotFound();
    }

    private function pay(array $charges, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/api/v1/pagos', array_filter([
            'villa_id' => $this->villa->id, 'tipo' => 'transferencia', 'cargos' => $charges,
            'comprobante' => UploadedFile::fake()->image('recibo.jpg'), ...$overrides,
        ], fn ($value) => $value !== null), ['Accept' => 'application/json']);
    }
}
