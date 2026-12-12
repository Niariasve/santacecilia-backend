<?php

namespace Tests\Feature;

use App\Services\Bitacora;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BitacoraTest extends TestCase
{
    use RefreshDatabase;

    public function test_entries_are_recorded_and_cannot_be_changed_or_deleted(): void
    {
        app(Bitacora::class)->registrar(7, 'publicacion.editada', 'publicacion', 3, ['titulo' => 'Antes'], ['titulo' => 'Después']);

        $entry = DB::table('bitacora')->sole();
        $this->assertSame([7, 'publicacion.editada', 3], [$entry->actor_id, $entry->accion, $entry->objeto_id]);
        $this->assertSame(['titulo' => 'Antes'], json_decode($entry->valor_anterior, true));

        foreach ([fn () => DB::table('bitacora')->update(['accion' => 'x']), fn () => DB::table('bitacora')->delete()] as $tamper) {
            try {
                $tamper();
                $this->fail('The audit trail accepted a change.');
            } catch (QueryException) {
                $this->assertSame(1, DB::table('bitacora')->where('accion', 'publicacion.editada')->count());
            }
        }
    }
}
