<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GeneracionAlicuotasTest extends PagosTestCase
{
    public function test_every_villa_gets_one_charge_due_on_the_fifteenth_in_local_time(): void
    {
        $other = $this->villaFor(User::factory()->create(), '2');
        DB::table('valores_villa')->insert(['villa_id' => $other->id, 'valor' => 9000]);

        $this->artisan('alicuotas:generar')->assertSuccessful();
        $this->artisan('alicuotas:generar')->assertSuccessful();

        $this->assertSame([8500, 9000], Cargo::query()->orderBy('villa_id')->pluck('valor')->all());
        $charge = Cargo::query()->first();
        $this->assertSame(['2026-11-01', 'Pendiente', '2026-11-16 04:59:59'], [$charge->periodo->toDateString(), $charge->estado, $charge->vence_en->toDateTimeString()]);
    }

    public function test_nothing_is_generated_before_the_configured_day_in_local_time(): void
    {
        // Still October 31st in Ecuador.
        $this->travelTo(Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        DB::table('configuraciones')->where('clave', 'dia_generacion')->update(['valor' => '1']);

        $this->artisan('alicuotas:generar');

        $this->assertSame(['2026-10-01'], Cargo::query()->get()->map(fn (Cargo $c) => $c->periodo->toDateString())->all());
    }

    public function test_only_pending_charges_past_their_date_become_overdue(): void
    {
        $pending = $this->cargo('2026-09');
        $review = $this->cargo('2026-10', ['estado' => Cargo::EN_REVISION]);
        $paid = $this->cargo('2026-08', ['estado' => Cargo::PAGADA]);

        $this->artisan('alicuotas:generar');

        $this->assertSame(['Vencida', 'En revisión', 'Pagada'], [$pending->refresh()->estado, $review->refresh()->estado, $paid->refresh()->estado]);
    }
}
