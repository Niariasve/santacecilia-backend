<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResidentAuthenticationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_phone_is_unique_but_a_deactivated_account_does_not_reserve_it(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $third = User::factory()->create();
        $phone = '+593990000001';
        DB::table('users')->where('id', $first->id)->update([
            'phone_normalized' => $phone, 'deactivated_at' => now(),
        ]);
        DB::table('users')->where('id', $second->id)->update(['phone_normalized' => $phone]);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('users')->where('id', $third->id)->update(['phone_normalized' => $phone]);
    }

    public function test_recovery_has_its_own_challenge_storage(): void
    {
        $this->assertTrue(Schema::hasColumns('resident_password_reset_challenges', [
            'id', 'user_id', 'code_hash', 'created_at', 'expires_at', 'failed_attempts',
        ]));
    }

    public function test_existing_phone_is_backfilled_without_changing_the_original_and_rollback_preserves_it(): void
    {
        $migration = require database_path('migrations/2026_12_01_000001_add_resident_authentication_schema.php');
        $migration->down();
        $user = $this->resident('099 000 0001', '001');

        $migration->up();
        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'phone' => '099 000 0001', 'phone_normalized' => '+593990000001',
        ]);

        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'phone_normalized'));
        $this->assertFalse(Schema::hasTable('resident_password_reset_challenges'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '099 000 0001']);
    }

    public function test_conflicting_legacy_phones_abort_before_changing_the_schema(): void
    {
        $migration = require database_path('migrations/2026_12_01_000001_add_resident_authentication_schema.php');
        $migration->down();
        $this->resident('099 000 0001', '001');
        $this->resident('+593990000001', '002');

        try {
            $migration->up();
            $this->fail('Expected migration to reject duplicate normalized phones.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Duplicate phone for resident IDs', $exception->getMessage());
            $this->assertFalse(Schema::hasColumn('users', 'phone_normalized'));
        }
    }

    private function resident(string $phone, string $number): User
    {
        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['phone' => $phone]);
        $villa = \App\Models\Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => $number]);
        DB::table('villa_ownerships')->insert(['user_id' => $user->id, 'villa_id' => $villa->id, 'started_at' => now()]);

        return $user;
    }
}
