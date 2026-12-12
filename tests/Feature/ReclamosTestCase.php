<?php

namespace Tests\Feature;

use App\Models\Reclamo;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class ReclamosTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $resident;

    protected User $admin;

    protected Villa $villa;

    protected int $agua;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->freezeSecond();

        $this->admin = User::factory()->create(['name' => 'Ana Lucas']);
        DB::table('user_roles')->insert(['user_id' => $this->admin->id, 'role' => 'administrator']);
        $this->resident = User::factory()->create();
        $this->villa = $this->villaFor($this->resident, '1');
        $this->agua = DB::table('categorias_reclamo')->where('clave', 'agua')->value('id');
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

    protected function reclamo(array $attributes = []): Reclamo
    {
        $reclamo = Reclamo::query()->create([
            'user_id' => $this->resident->id, 'villa_id' => $this->villa->id, 'categoria_id' => $this->agua,
            'asunto' => 'Fuga de agua', 'descripcion' => 'Sale agua de una tapa.', 'en_area_comun' => false,
            'estado' => Reclamo::NUEVO, 'plazo_horas' => 24, 'vence_en' => now()->addHours(24), 'creado_en' => now(),
            ...$attributes,
        ]);
        $reclamo->registrarEvento($reclamo->user_id);

        return $reclamo;
    }
}
