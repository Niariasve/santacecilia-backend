<?php

namespace Tests\Feature;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VillaColumnMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_renaming_preserves_existing_identifiers_and_compound_uniqueness(): void
    {
        $this->assertTrue(Schema::hasColumns('villas', ['stage', 'block', 'number']));
        $migration = require database_path('migrations/2026_11_29_000000_rename_villa_identity_columns.php');
        $migration->down();

        $legacy = ['etapa' => '02', 'manzana' => '007', 'numero' => '01'];
        $id = DB::table('villas')->insertGetId($legacy);
        $migration->up();

        $identity = ['stage' => '02', 'block' => '007', 'number' => '01'];
        $this->assertDatabaseHas('villas', ['id' => $id, ...$identity]);
        $this->assertFalse(Schema::hasColumn('villas', 'etapa'));
        $this->assertTrue(Schema::hasIndex('villas', ['stage', 'block', 'number'], 'unique'));

        try {
            DB::transaction(fn () => DB::table('villas')->insert($identity));
            $this->fail('The database accepted a duplicate identity after migration.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('villas', 1);
        }

        $migration->down();
        $this->assertDatabaseHas('villas', ['id' => $id, ...$legacy]);
        $this->assertTrue(Schema::hasIndex('villas', ['etapa', 'manzana', 'numero'], 'unique'));
        $migration->up();
    }
}
