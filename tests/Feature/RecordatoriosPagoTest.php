<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\User;
use App\Services\GestionCobros;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** HU-NT-01 · RF-AL-11, RF-AL-21 · RF-NT-01. Today is 2026-11-10; November charges are due on the 15th. */
class RecordatoriosPagoTest extends PagosTestCase
{
    public function test_a_pending_charge_is_reminded_three_days_before_it_is_due_and_only_once(): void
    {
        $charge = $this->cargo('2026-11');

        $this->artisan('notificaciones:pagos')->assertSuccessful();
        $this->assertCount(0, $this->notices($this->resident));

        $this->travelTo(Carbon::parse('2026-11-13 12:00:00', 'UTC'));
        $this->artisan('notificaciones:pagos')->assertSuccessful();
        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $notices = $this->notices($this->resident);
        $this->assertCount(1, $notices);
        $this->assertSame(
            ['pago', 'Recordatorio de pago', 'Tu alícuota de noviembre 2026 vence el 15/11/2026.', $this->villa->id, 'cargo', $charge->id],
            [$notices[0]->categoria, $notices[0]->titulo, $notices[0]->mensaje, $notices[0]->villa_id, $notices[0]->objeto_tipo, $notices[0]->objeto_id],
        );
    }

    public function test_the_administration_changes_how_many_days_in_advance(): void
    {
        $this->cargo('2026-11');
        app(GestionCobros::class)->configurar($this->admin, ['dias_recordatorio' => 7]);

        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $this->assertSame(['Recordatorio de pago'], $this->notices($this->resident)->pluck('titulo')->all());
        $this->assertInvalid(fn () => app(GestionCobros::class)->configurar($this->admin, ['dias_recordatorio' => 0]));
        $this->assertInvalid(fn () => app(GestionCobros::class)->configurar($this->admin, ['dias_recordatorio' => 15]));
    }

    public function test_charges_under_review_or_paid_are_not_reminded(): void
    {
        $this->cargo('2026-11', ['estado' => Cargo::EN_REVISION]);
        $this->cargo('2026-12', ['estado' => Cargo::PAGADA, 'villa_id' => $this->villaFor(User::factory()->create(), '2')->id]);
        $this->travelTo(Carbon::parse('2026-11-14 12:00:00', 'UTC'));

        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $this->assertSame(0, DB::table('notificaciones')->count());
    }

    public function test_an_overdue_charge_gets_one_late_notice_even_before_it_is_marked_overdue(): void
    {
        $marked = $this->cargo('2026-09', ['estado' => Cargo::VENCIDA]);
        $unmarked = $this->cargo('2026-10');

        $this->artisan('notificaciones:pagos')->assertSuccessful();
        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $notices = $this->notices($this->resident);
        $this->assertSame(['Alícuota vencida', 'Alícuota vencida'], $notices->pluck('titulo')->all());
        $this->assertSame([$marked->id, $unmarked->id], $notices->pluck('objeto_id')->all());
        $this->assertSame('Tu alícuota de septiembre 2026 venció el 15/09/2026. Págala cuanto antes.', $notices[0]->mensaje);
    }

    public function test_a_reminded_charge_that_later_expires_still_gets_its_late_notice(): void
    {
        $this->cargo('2026-11');
        $this->travelTo(Carbon::parse('2026-11-13 12:00:00', 'UTC'));
        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $this->travelTo(Carbon::parse('2026-11-17 12:00:00', 'UTC'));
        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $this->assertSame(['Recordatorio de pago', 'Alícuota vencida'], $this->notices($this->resident)->pluck('titulo')->all());
    }

    public function test_a_new_owner_is_not_reminded_of_charges_from_before_the_previous_owner_left(): void
    {
        $this->cargo('2026-09', ['estado' => Cargo::VENCIDA, 'generado_en' => '2026-09-01 05:00:00']);
        DB::table('villa_ownerships')->where('villa_id', $this->villa->id)->update(['ended_at' => '2026-10-01 00:00:00']);
        $newOwner = User::factory()->create();
        DB::table('villa_ownerships')->insert(['villa_id' => $this->villa->id, 'user_id' => $newOwner->id, 'started_at' => '2026-10-01 00:00:00']);

        $this->artisan('notificaciones:pagos')->assertSuccessful();

        $this->assertCount(0, $this->notices($newOwner));
        $this->assertCount(0, $this->notices($this->resident));
    }

    private function notices(User $user): \Illuminate\Support\Collection
    {
        return DB::table('notificaciones')->where('user_id', $user->id)->orderBy('id')->get();
    }

    private function assertInvalid(\Closure $action): void
    {
        try {
            $action();
            $this->fail('Expected an error on dias_recordatorio.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dias_recordatorio', $exception->errors());
        }
    }
}
