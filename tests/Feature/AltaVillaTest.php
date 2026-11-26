<?php

namespace Tests\Feature;

use App\Models\Villa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AltaVillaTest extends TestCase
{
    use RefreshDatabase;

    public function test_alta_persists_the_original_identifiers(): void
    {
        $identidad = ['etapa' => '02', 'manzana' => '007', 'numero' => '01'];

        $villa = Villa::query()->create($identidad);

        $this->assertSame($identidad, $villa->fresh()->only(array_keys($identidad)));
    }

    public function test_database_rejects_a_duplicate_identity(): void
    {
        $identidad = ['etapa' => '02', 'manzana' => '007', 'numero' => '01'];
        Villa::query()->create($identidad);

        try {
            DB::table('villas')->insert($identidad);
            $this->fail('The database accepted a duplicate villa.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('villas', 1);
        }
    }

    public function test_distinct_identities_can_share_two_components(): void
    {
        Villa::query()->create(['etapa' => '02', 'manzana' => '007', 'numero' => '01']);
        Villa::query()->create(['etapa' => '2', 'manzana' => '007', 'numero' => '01']);
        Villa::query()->create(['etapa' => '02', 'manzana' => '7', 'numero' => '01']);
        Villa::query()->create(['etapa' => '02', 'manzana' => '007', 'numero' => '1']);

        $this->assertDatabaseCount('villas', 4);
    }
}
