<?php

namespace Tests\Feature;

use App\Models\Publicacion;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class PublicacionesTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $resident;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->freezeSecond();

        $this->admin = User::factory()->create(['name' => 'Example Admin']);
        DB::table('user_roles')->insert(['user_id' => $this->admin->id, 'role' => 'administrator']);
        $this->resident = $this->resident('Carlos Alberto Mendoza Vera', '1');
        $this->actingAsResident($this->resident);
    }

    protected function resident(string $name, string $number): User
    {
        $user = User::factory()->create(['name' => $name]);
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => $number]);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()]);

        return $user;
    }

    protected function actingAsResident(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test device', ['resident-mobile'])->plainTextToken);
    }

    protected function publicacion(array $attributes = []): Publicacion
    {
        return Publicacion::query()->create([
            'autor_id' => $this->admin->id,
            'categoria' => 'general',
            'titulo' => 'Aviso de prueba',
            'texto' => 'Texto de prueba.',
            'publicar_en' => now()->subHour(),
            ...$attributes,
        ]);
    }
}
