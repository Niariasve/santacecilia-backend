<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConvocatoriaPublicada;
use App\Notifications\FacturaDisponible;
use App\Services\GestionFacturas;
use App\Services\GestionPublicaciones;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** HU-NT-01 · RF-NT-07. */
class CorreosNotificacionTest extends PagosTestCase
{
    private User $accountant;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $this->accountant->id, 'role' => 'accountant']);
    }

    public function test_an_uploaded_invoice_is_emailed_to_its_owner_with_the_pdf_attached(): void
    {
        $neighbour = User::factory()->create();
        $this->villaFor($neighbour, '2');
        $charge = $this->cargo('2026-11');

        app(GestionFacturas::class)->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000001', fecha: '2026-11-06');

        Notification::assertSentTo($this->resident, FacturaDisponible::class, function (FacturaDisponible $notification): bool {
            $mail = $notification->toMail($this->resident);
            ['data' => $content, 'name' => $name] = $mail->rawAttachments[0];

            return $notification->afterCommit === true
                && $mail->subject === 'Tu factura de noviembre 2026 está disponible'
                && $content === "%PDF-1.4\n%%EOF\n"
                && $name === 'factura-001-001-000000001.pdf'
                && str_contains(implode(' ', $mail->introLines), '001-001-000000001')
                && str_contains(implode(' ', $mail->introLines), 'etapa 01, manzana 01, villa 1');
        });
        Notification::assertNotSentTo($neighbour, FacturaDisponible::class);
    }

    public function test_a_replaced_invoice_is_emailed_again_as_an_update(): void
    {
        $charge = $this->cargo('2026-11');
        $service = app(GestionFacturas::class);
        $service->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000001', fecha: '2026-11-06');

        $service->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000002', fecha: '2026-11-07');

        Notification::assertSentToTimes($this->resident, FacturaDisponible::class, 2);
        Notification::assertSentTo($this->resident, FacturaDisponible::class, fn (FacturaDisponible $notification): bool => $notification->toMail($this->resident)->subject === 'Actualizamos tu factura de noviembre 2026');
    }

    public function test_an_owner_without_a_verified_email_gets_no_email(): void
    {
        $this->resident->forceFill(['email_verified_at' => null])->save();
        $charge = $this->cargo('2026-11');

        app(GestionFacturas::class)->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000001', fecha: '2026-11-06');

        Notification::assertNothingSent();
        $this->assertSame(1, DB::table('notificaciones')->where('user_id', $this->resident->id)->count());
    }

    public function test_an_official_call_is_emailed_to_every_resident_when_it_is_announced(): void
    {
        $neighbour = User::factory()->create();
        $this->villaFor($neighbour, '2');
        $unverified = User::factory()->unverified()->create();
        $this->villaFor($unverified, '3');
        $service = app(GestionPublicaciones::class);

        $service->crear($this->admin, ['categoria' => 'general', 'titulo' => 'Aviso', 'texto' => 'x']);
        Notification::assertNothingSent();

        $service->crear($this->admin, [
            'categoria' => 'convocatoria', 'titulo' => 'Asamblea', 'texto' => 'Se tratará el presupuesto.',
            'evento_en' => '2026-11-20T19:00:00-05:00', 'evento_lugar' => 'Casa Club',
        ]);

        Notification::assertSentTo([$this->resident, $neighbour], ConvocatoriaPublicada::class, function (ConvocatoriaPublicada $notification): bool {
            $mail = $notification->toMail(new User());

            return $mail->subject === 'Convocatoria: Asamblea'
                && str_contains(implode(' ', $mail->introLines), 'Se tratará el presupuesto.')
                && str_contains(implode(' ', $mail->introLines), '20/11/2026 19:00')
                && str_contains(implode(' ', $mail->introLines), 'Casa Club');
        });
        Notification::assertNotSentTo([$unverified, $this->admin], ConvocatoriaPublicada::class);
    }

    public function test_a_scheduled_call_is_emailed_once_when_it_becomes_visible(): void
    {
        app(GestionPublicaciones::class)->crear($this->admin, [
            'categoria' => 'convocatoria', 'titulo' => 'Asamblea', 'texto' => 'x', 'publicar_en' => now()->addDay()->toIso8601String(),
        ]);
        Notification::assertNothingSent();

        $this->travel(2)->days();
        $this->artisan('notificaciones:publicaciones')->assertSuccessful();
        $this->artisan('notificaciones:publicaciones')->assertSuccessful();

        Notification::assertSentToTimes($this->resident, ConvocatoriaPublicada::class, 1);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('factura.pdf', "%PDF-1.4\n%%EOF\n");
    }
}
