<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\User;
use App\Models\Villa;
use App\Services\Alicuotas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class PagosTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $resident;

    protected User $admin;

    protected Villa $villa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-10 12:00:00', 'UTC'));

        $this->admin = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $this->admin->id, 'role' => 'administrator']);
        $this->resident = User::factory()->create();
        $this->villa = $this->villaFor($this->resident, '1');
        $this->actingAsResident($this->resident);
    }

    protected function villaFor(User $user, string $number): Villa
    {
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => $number]);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()]);

        return $villa;
    }

    protected function actingAsResident(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test device', ['resident-mobile'])->plainTextToken);
    }

    protected function cargo(string $mes, array $attributes = []): Cargo
    {
        return Cargo::query()->create([
            'villa_id' => $this->villa->id, 'tipo' => Cargo::ALICUOTA, 'valor' => 8500, 'estado' => Cargo::PENDIENTE,
            ...app(Alicuotas::class)->fechas(Carbon::parse("{$mes}-01")),
            ...$attributes,
        ]);
    }
}
