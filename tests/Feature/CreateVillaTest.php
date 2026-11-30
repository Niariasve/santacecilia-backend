<?php

namespace Tests\Feature;

use App\Models\Villa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreateVillaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_persists_the_original_identifiers(): void
    {
        $identity = ['stage' => '02', 'block' => '007', 'number' => '01'];

        $villa = Villa::query()->create($identity);

        $this->assertSame($identity, $villa->fresh()->only(array_keys($identity)));
    }

    public function test_database_rejects_a_duplicate_identity(): void
    {
        $identity = ['stage' => '02', 'block' => '007', 'number' => '01'];
        Villa::query()->create($identity);

        try {
            DB::transaction(fn () => DB::table('villas')->insert($identity));
            $this->fail('The database accepted a duplicate villa.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('villas', 1);
        }
    }

    public function test_distinct_identities_can_share_two_components(): void
    {
        Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '01']);
        Villa::query()->create(['stage' => '2', 'block' => '007', 'number' => '01']);
        Villa::query()->create(['stage' => '02', 'block' => '7', 'number' => '01']);
        Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '1']);

        $this->assertDatabaseCount('villas', 4);
    }
}
