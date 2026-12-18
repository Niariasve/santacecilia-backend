<?php

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\Reclamo;
use App\Models\User;
use App\Services\GestionCobros;
use App\Services\GestionFacturas;
use App\Services\GestionPublicaciones;
use App\Services\GestionReclamos;
use App\Services\RegistrarPago;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** HU-NT-01 · RF-NT-01, RF-NT-09, RF-NT-10, RF-NT-11. */
class NotificacionesEventosTest extends PagosTestCase
{
    public function test_a_claim_status_change_and_an_administration_message_notify_its_author(): void
    {
        $reclamo = $this->reclamo();
        $claims = app(GestionReclamos::class);

        $claims->abrir($this->admin, $reclamo);
        $claims->ponerEnEspera($this->admin, $reclamo, 'Esperamos al proveedor.');
        $claims->responder($this->admin, $reclamo, '¿Puede enviarnos otra foto?');

        $this->assertSame(
            [
                ['reclamo', "Tu reclamo #{$reclamo->id} está en «Asignado»", 'Revisa el avance en la línea de tiempo de tu reclamo.'],
                ['reclamo', "Tu reclamo #{$reclamo->id} está en «En espera»", 'Esperamos al proveedor.'],
                ['reclamo', "Nuevo mensaje en tu reclamo #{$reclamo->id}", '¿Puede enviarnos otra foto?'],
            ],
            $this->notices($this->resident)->map(fn (object $n): array => [$n->categoria, $n->titulo, $n->mensaje])->all(),
        );
        $first = $this->notices($this->resident)->first();
        $this->assertSame([$this->villa->id, 'reclamo', $reclamo->id], [$first->villa_id, $first->objeto_tipo, $first->objeto_id]);
        $this->assertCount(0, $this->notices($this->admin));
    }

    public function test_a_payment_decision_notifies_the_payer_with_the_villa_and_the_reason(): void
    {
        $approved = $this->payment($this->cargo('2026-10'));
        $rejected = $this->payment($this->cargo('2026-11'));

        app(GestionCobros::class)->aprobar($this->admin, $approved);
        app(GestionCobros::class)->rechazar($this->admin, $rejected, 'Monto incompleto');

        $notices = $this->notices($this->resident);
        $this->assertSame(['Tu pago fue aprobado', 'Tu pago fue rechazado'], $notices->pluck('titulo')->all());
        $this->assertSame('Monto incompleto', $notices[1]->mensaje);
        $this->assertSame([$this->villa->id, 'pago', $rejected->id, 'pago'], [$notices[1]->villa_id, $notices[1]->objeto_tipo, $notices[1]->objeto_id, $notices[1]->categoria]);
    }

    public function test_uploading_or_replacing_an_invoice_notifies_only_the_owners_who_can_see_the_charge(): void
    {
        $accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $accountant->id, 'role' => 'accountant']);
        $neighbour = User::factory()->create();
        $this->villaFor($neighbour, '2');
        $charge = $this->cargo('2026-11');

        app(GestionFacturas::class)->cargar($accountant, $charge, $this->pdf(), numero: '001-001-000000001', fecha: '2026-11-06');
        app(GestionFacturas::class)->cargar($accountant, $charge, $this->pdf(), numero: '001-001-000000002', fecha: '2026-11-07');

        $this->assertSame(['Tu factura ya está disponible', 'Actualizamos tu factura'], $this->notices($this->resident)->pluck('titulo')->all());
        $this->assertSame(['factura', 'cargo', $charge->id, $this->villa->id], $this->notices($this->resident)->map(
            fn (object $n): array => [$n->categoria, $n->objeto_tipo, $n->objeto_id, $n->villa_id],
        )->first());
        $this->assertCount(0, $this->notices($neighbour));
    }

    public function test_a_special_fee_notifies_the_owners_of_the_chosen_villas_only(): void
    {
        $neighbour = User::factory()->create();
        $other = $this->villaFor($neighbour, '2');
        $third = User::factory()->create();
        $this->villaFor($third, '3');

        app(GestionCobros::class)->cuotaEspecial($this->admin, [$this->villa->id, $other->id], 'Reparación de la bomba', 2500, '2026-12-20');

        $this->assertSame(['Nueva cuota especial: Reparación de la bomba'], $this->notices($this->resident)->pluck('titulo')->all());
        $this->assertSame([$other->id], $this->notices($neighbour)->pluck('villa_id')->all());
        $this->assertCount(0, $this->notices($third));
    }

    public function test_a_published_notice_reaches_every_resident_once_and_never_the_administration(): void
    {
        $neighbour = User::factory()->create();
        $this->villaFor($neighbour, '2');
        $service = app(GestionPublicaciones::class);

        $now = $service->crear($this->admin, ['categoria' => 'aviso_oficial', 'titulo' => 'Corte de agua', 'texto' => 'Mañana.']);
        $later = $service->crear($this->admin, [
            'categoria' => 'general', 'titulo' => 'Mantenimiento', 'texto' => 'Pasado.', 'publicar_en' => now()->addDay()->toIso8601String(),
        ]);

        $this->assertSame(['Corte de agua'], $this->notices($this->resident)->pluck('titulo')->all());
        $this->assertSame(['Corte de agua'], $this->notices($neighbour)->pluck('titulo')->all());
        $this->assertSame(['publicacion', $now->id], [$this->notices($neighbour)[0]->objeto_tipo, $this->notices($neighbour)[0]->objeto_id]);
        $this->assertNull($this->notices($neighbour)[0]->villa_id);
        $this->assertCount(0, $this->notices($this->admin));

        $this->travel(2)->days();
        $this->artisan('notificaciones:publicaciones')->assertSuccessful();
        $this->artisan('notificaciones:publicaciones')->assertSuccessful();

        $this->assertSame(['Corte de agua', 'Mantenimiento'], $this->notices($this->resident)->pluck('titulo')->all());
        $this->assertSame($later->id, $this->notices($this->resident)[1]->objeto_id);
    }

    public function test_a_withdrawn_or_expired_publication_is_never_announced(): void
    {
        $service = app(GestionPublicaciones::class);
        $withdrawn = $service->crear($this->admin, [
            'categoria' => 'general', 'titulo' => 'Retirada', 'texto' => 'x', 'publicar_en' => now()->addHour()->toIso8601String(),
        ]);
        $service->retirar($this->admin, $withdrawn);
        $service->crear($this->admin, [
            'categoria' => 'general', 'titulo' => 'Caducada', 'texto' => 'x',
            'publicar_en' => now()->addHour()->toIso8601String(), 'vigente_hasta' => now()->addHours(2)->toIso8601String(),
        ]);

        $this->travel(3)->hours();
        $this->artisan('notificaciones:publicaciones')->assertSuccessful();

        $this->assertCount(0, $this->notices($this->resident));
    }

    public function test_an_administration_reply_to_a_comment_notifies_its_author(): void
    {
        $publication = app(GestionPublicaciones::class)->crear($this->admin, ['categoria' => 'general', 'titulo' => 'Aviso', 'texto' => 'x']);
        $comment = $publication->comentarios()->create([
            'user_id' => $this->resident->id, 'de_administracion' => false, 'texto' => '¿A qué hora?', 'creado_en' => now(),
        ]);

        app(GestionPublicaciones::class)->responder($this->admin, $comment, 'A las 8:00.');

        $reply = $this->notices($this->resident)->last();
        $this->assertSame(['publicacion', 'La administración respondió tu comentario', 'A las 8:00.', 'publicacion', $publication->id], [
            $reply->categoria, $reply->titulo, $reply->mensaje, $reply->objeto_tipo, $reply->objeto_id,
        ]);
    }

    /** HU-NT-02 · RF-NT-03, RF-NT-09. */
    public function test_a_new_claim_and_a_resident_message_notify_every_active_administrator(): void
    {
        $second = User::factory()->create();
        $gone = User::factory()->create(['deactivated_at' => now()]);
        $accountant = User::factory()->create();
        DB::table('user_roles')->insert([
            ['user_id' => $second->id, 'role' => 'administrator'],
            ['user_id' => $gone->id, 'role' => 'administrator'],
            ['user_id' => $accountant->id, 'role' => 'accountant'],
        ]);
        $id = $this->postJson('/api/v1/reclamos', [
            'villa_id' => $this->villa->id,
            'categoria_id' => DB::table('categorias_reclamo')->where('clave', 'agua')->value('id'),
            'asunto' => 'Fuga de agua', 'descripcion' => 'Sale agua.', 'en_area_comun' => false,
        ])->assertCreated()->json('data.numero');
        $this->postJson("/api/v1/reclamos/{$id}/mensajes", ['texto' => 'Sigue goteando.'])->assertCreated();

        foreach ([$this->admin, $second] as $administrator) {
            $this->assertSame(
                [
                    ['reclamo', "Nuevo reclamo #{$id}", 'Fuga de agua', $this->villa->id, 'reclamo', $id],
                    ['reclamo', "Mensaje nuevo en el reclamo #{$id}", 'Sigue goteando.', $this->villa->id, 'reclamo', $id],
                ],
                $this->notices($administrator)->map(fn (object $n): array => [
                    $n->categoria, $n->titulo, $n->mensaje, $n->villa_id, $n->objeto_tipo, $n->objeto_id,
                ])->all(),
            );
        }
        $this->assertCount(0, $this->notices($gone));
        $this->assertCount(0, $this->notices($accountant));
        $this->assertCount(0, $this->notices($this->resident));
    }

    /** SQLite ignores column lengths; PostgreSQL would roll the whole action back. */
    public function test_long_texts_are_cut_to_the_column_sizes(): void
    {
        $reclamo = $this->reclamo();
        app(GestionReclamos::class)->responder($this->admin, $reclamo, str_repeat('a', 1000));
        app(GestionCobros::class)->rechazar($this->admin, $this->payment($this->cargo('2026-10')), str_repeat('b', 1000));
        app(GestionCobros::class)->cuotaEspecial($this->admin, [$this->villa->id], str_repeat('c', 120), 100, '2026-12-20');

        $notices = $this->notices($this->resident);
        $this->assertCount(3, $notices);
        foreach ($notices as $notice) {
            $this->assertLessThanOrEqual(120, mb_strlen($notice->titulo));
            $this->assertLessThanOrEqual(255, mb_strlen($notice->mensaje));
        }
        $this->assertStringEndsWith('...', $notices[0]->mensaje);
    }

    private function notices(User $user): \Illuminate\Support\Collection
    {
        return DB::table('notificaciones')->where('user_id', $user->id)->orderBy('id')->get();
    }

    private function reclamo(): Reclamo
    {
        return Reclamo::query()->create([
            'user_id' => $this->resident->id, 'villa_id' => $this->villa->id,
            'categoria_id' => DB::table('categorias_reclamo')->where('clave', 'agua')->value('id'),
            'asunto' => 'Fuga de agua', 'descripcion' => 'Sale agua.', 'en_area_comun' => false,
            'estado' => Reclamo::NUEVO, 'plazo_horas' => 24, 'vence_en' => now()->addHours(24), 'creado_en' => now(),
        ]);
    }

    private function payment($charge): Pago
    {
        return app(RegistrarPago::class)($this->resident, $this->villa->id, 'deposito', [$charge->id], UploadedFile::fake()->image('r'.$charge->id.'.png', 20, 21 + $charge->id));
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('factura.pdf', "%PDF-1.4\n%%EOF\n");
    }
}
