<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\Reclamo;
use App\Models\User;
use App\Models\Villa;
use App\Services\RegistrarPago;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * The resident deletes their own account from the app (docs/decisiones/011).
 * HU-AU-04 · RF-AU-07 · RNF-01, RNF-03. Today is 2026-11-10.
 */
class EliminacionCuentaTest extends PagosTestCase
{
    private Villa $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resident->forceFill([
            'name' => 'Example Resident', 'email' => 'resident@example.test', 'password' => Hash::make('Secreta2026'),
            'cedula' => '0912345675', 'phone' => '+593990000001', 'phone_normalized' => '+593990000001',
            'emergency_contact_name' => 'Example Contact', 'emergency_contact_phone' => '0990000009',
            'emergency_contact_relationship' => 'Hermana', 'profile_photo_path' => 'perfiles/foto.jpg',
        ])->save();
        Storage::disk('local')->put('perfiles/foto.jpg', 'imagen');
        $this->second = $this->villaFor($this->resident, '2');
    }

    public function test_the_resident_deletes_the_account_and_every_villa_is_unlinked(): void
    {
        $open = $this->reclamo($this->villa, Reclamo::EN_PROGRESO);
        $done = $this->reclamo($this->second, Reclamo::RESUELTO);
        $late = $this->cargo('2026-10');
        $payment = $this->payment($this->villa, [$late->id]);
        $other = User::factory()->create(['email' => 'other@example.test']);
        $otherVilla = $this->villaFor($other, '3');

        $this->deleteJson('/api/v1/me', ['current_password' => 'Secreta2026'])
            ->assertOk()
            ->assertJsonPath('message', 'Eliminamos tu cuenta y tus datos personales.');

        $this->assertNull(DB::table('villa_ownerships')->where('user_id', $this->resident->id)->whereNull('ended_at')->first());
        $this->assertSame(Reclamo::RECHAZADO, $open->refresh()->estado);
        $this->assertSame(Reclamo::RESUELTO, $done->refresh()->estado);
        $this->assertSame(Pago::RECHAZADO, $payment->refresh()->estado);
        $this->assertSame('Cuenta eliminada', $payment->motivo);
        $this->assertSame(Cargo::VENCIDA, $late->refresh()->estado);
        $this->assertDatabaseHas('eventos_reclamo', ['reclamo_id' => $open->id, 'detalle' => 'Cuenta eliminada']);
        $this->assertNotNull(DB::table('villa_ownerships')->where('villa_id', $otherVilla->id)->whereNull('ended_at')->first());
        $this->assertNull($other->refresh()->deactivated_at);
    }

    public function test_the_personal_data_is_removed_and_the_sessions_are_closed(): void
    {
        DB::table('villa_invitations')->insert([
            'villa_id' => $this->villa->id, 'created_by' => $this->admin->id, 'name' => 'Example Resident',
            'phone' => '0990000001', 'email' => 'resident@example.test', 'encrypted_code' => 'x', 'code_hash' => str_repeat('a', 64),
            'created_at' => now()->subWeek(), 'expires_at' => now(), 'consumed_at' => now()->subDays(6),
        ]);

        $this->deleteJson('/api/v1/me', ['current_password' => 'Secreta2026'])->assertOk();

        $cuenta = $this->resident->refresh();
        $this->assertNotNull($cuenta->deactivated_at);
        $this->assertSame('Cuenta eliminada', $cuenta->name);
        $this->assertSame("cuenta-eliminada-{$cuenta->id}@eliminada.invalid", $cuenta->email);
        $this->assertNull($cuenta->cedula);
        $this->assertNull($cuenta->phone);
        $this->assertNull($cuenta->phone_normalized);
        $this->assertNull($cuenta->emergency_contact_name);
        $this->assertNull($cuenta->emergency_contact_phone);
        $this->assertNull($cuenta->emergency_contact_relationship);
        $this->assertNull($cuenta->profile_photo_path);
        $this->assertFalse(Hash::check('Secreta2026', $cuenta->password));
        Storage::disk('local')->assertMissing('perfiles/foto.jpg');
        $this->assertSame(0, $cuenta->tokens()->count());

        $invitacion = DB::table('villa_invitations')->where('villa_id', $this->villa->id)->first();
        $this->assertSame('Cuenta eliminada', $invitacion->name);
        $this->assertSame('', $invitacion->phone);
        $this->assertSame("cuenta-eliminada-{$cuenta->id}@eliminada.invalid", $invitacion->email);

        $registro = DB::table('bitacora')->where('accion', 'cuenta.eliminada')->where('objeto_id', $cuenta->id)->first();
        $this->assertNotNull($registro);
        $this->assertSame($cuenta->id, (int) $registro->actor_id);
        foreach (['resident@example.test', '0912345675', 'Example Resident', '0990000001'] as $personal) {
            $this->assertStringNotContainsString($personal, (string) $registro->valor_anterior.$registro->valor_nuevo);
        }

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['identifier' => 'resident@example.test', 'password' => 'Secreta2026'])
            ->assertUnprocessable();
    }

    public function test_the_account_stays_when_the_password_is_wrong_or_missing(): void
    {
        $open = $this->reclamo($this->villa, Reclamo::NUEVO);

        $this->deleteJson('/api/v1/me', ['current_password' => 'Equivocada1'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->deleteJson('/api/v1/me')
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->assertNull($this->resident->refresh()->deactivated_at);
        $this->assertSame('resident@example.test', $this->resident->email);
        $this->assertSame(Reclamo::NUEVO, $open->refresh()->estado);
        $this->assertSame(2, DB::table('villa_ownerships')->where('user_id', $this->resident->id)->whereNull('ended_at')->count());
        Storage::disk('local')->assertExists('perfiles/foto.jpg');
    }

    public function test_repeated_wrong_passwords_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->deleteJson('/api/v1/me', ['current_password' => 'Equivocada1'])->assertUnprocessable();
        }

        $this->deleteJson('/api/v1/me', ['current_password' => 'Secreta2026'])->assertStatus(429);
        $this->assertNull($this->resident->refresh()->deactivated_at);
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
        return app(RegistrarPago::class)($this->resident, $villa->id, 'deposito', $charges, UploadedFile::fake()->image('r.png', 20, 22));
    }
}
