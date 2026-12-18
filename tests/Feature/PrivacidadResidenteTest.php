<?php

namespace Tests\Feature;

use App\Models\Reclamo;
use App\Models\User;
use App\Notifications\SolicitudDatosPersonales;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;

/** HU-AU-04 · RF-AU-03, RF-AU-04 · RNF-01. */
class PrivacidadResidenteTest extends ReclamosTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['privacidad.correo_solicitudes' => 'privacidad@example.test']);
        $this->resident->forceFill(['name' => 'Example Resident', 'email' => 'resident@example.test', 'cedula' => '0912345678'])->save();
    }

    public function test_a_data_request_is_sent_to_the_administration_by_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/me/data-requests', ['type' => 'rectificacion', 'detail' => 'Mi cédula está mal escrita.'])
            ->assertStatus(202)
            ->assertJsonPath('message', 'Enviamos tu solicitud a la administración. Te responderemos por correo.');

        Notification::assertSentTo(new AnonymousNotifiable(), SolicitudDatosPersonales::class, function ($notification, $channels, $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'privacidad@example.test'
                && $mail->replyTo === [['resident@example.test', null]]
                && str_contains(implode(' ', array_merge($mail->introLines, [$mail->subject])), 'rectificación')
                && str_contains(implode(' ', $mail->introLines), 'Mi cédula está mal escrita.')
                && str_contains(implode(' ', $mail->introLines), '0912345678');
        });
    }

    public function test_the_detail_is_optional_only_for_an_access_request(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/me/data-requests', ['type' => 'acceso'])->assertStatus(202);
        $this->postJson('/api/v1/me/data-requests', ['type' => 'eliminacion'])
            ->assertUnprocessable()->assertJsonValidationErrors('detail');
        $this->postJson('/api/v1/me/data-requests', ['type' => 'otra', 'detail' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson('/api/v1/me/data-requests', ['type' => 'oposicion', 'detail' => str_repeat('a', 1001)])
            ->assertUnprocessable()->assertJsonValidationErrors('detail');

        Notification::assertSentOnDemandTimes(SolicitudDatosPersonales::class, 1);
    }

    public function test_the_request_fails_with_guidance_when_the_destination_is_not_configured(): void
    {
        Notification::fake();
        config(['privacidad.correo_solicitudes' => null]);

        $this->postJson('/api/v1/me/data-requests', ['type' => 'acceso'])
            ->assertStatus(503)->assertJsonPath('message', 'No pudimos enviar tu solicitud. Inténtalo más tarde o escribe a la administración.');
        Notification::assertNothingSent();
    }

    public function test_the_request_fails_with_guidance_when_the_email_cannot_be_delivered(): void
    {
        Notification::partialMock()->shouldReceive('sendNow')->once()->andThrow(new TransportException('Unavailable.'));

        $this->postJson('/api/v1/me/data-requests', ['type' => 'acceso'])
            ->assertStatus(503)->assertJsonPath('message', 'No pudimos enviar tu solicitud. Inténtalo más tarde o escribe a la administración.');
    }

    public function test_the_copy_of_the_data_contains_only_the_residents_own_records(): void
    {
        $other = User::factory()->create(['name' => 'Other Resident']);
        $otherVilla = $this->villaFor($other, '2');
        DB::table('user_legal_acceptances')->insert([
            'user_id' => $this->resident->id, 'terms_version' => '1.0', 'privacy_version' => '1.2', 'accepted_at' => '2026-10-01 00:00:00',
        ]);
        $reclamo = $this->reclamo(['asunto' => 'Fuga de agua']);
        DB::table('mensajes_reclamo')->insert(['reclamo_id' => $reclamo->id, 'user_id' => $this->resident->id, 'de_administracion' => false, 'texto' => 'Sigue la fuga.', 'creado_en' => now()]);
        Reclamo::query()->create([
            'user_id' => $other->id, 'villa_id' => $otherVilla->id, 'categoria_id' => $this->agua, 'asunto' => 'Reclamo ajeno',
            'descripcion' => 'x', 'en_area_comun' => false, 'estado' => Reclamo::NUEVO, 'plazo_horas' => 24, 'vence_en' => now()->addDay(), 'creado_en' => now(),
        ]);

        $response = $this->getJson('/api/v1/me/data-export')->assertOk();

        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $data = $response->json('data');
        $this->assertSame('Example Resident', $data['account']['name']);
        $this->assertSame('0912345678', $data['account']['cedula']);
        $this->assertSame('resident@example.test', $data['account']['email']);
        $this->assertSame('1.2', $data['legal_acceptances'][0]['privacy_version']);
        $this->assertSame(['Fuga de agua'], array_column($data['claims'], 'asunto'));
        $this->assertSame('Sigue la fuga.', $data['claims'][0]['messages'][0]['texto']);
        $this->assertSame([$this->villa->id], array_column($data['villas'], 'id'));
        $this->assertStringNotContainsString('Other Resident', $response->getContent());
        $this->assertStringNotContainsString('Reclamo ajeno', $response->getContent());
    }

    public function test_the_copy_of_the_data_never_includes_secrets(): void
    {
        $response = $this->getJson('/api/v1/me/data-export')->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString($this->resident->password, $content);
        $this->assertStringNotContainsString('remember_token', $content);
        $this->assertStringNotContainsString('personal_access_tokens', $content);
        $this->assertStringNotContainsString('ruta_comprobante', $content);
    }

    public function test_privacy_operations_require_a_resident_token(): void
    {
        $this->app['auth']->forgetGuards();
        $this->withoutToken();

        $this->postJson('/api/v1/me/data-requests', ['type' => 'acceso'])->assertUnauthorized();
        $this->getJson('/api/v1/me/data-export')->assertUnauthorized();
    }
}
