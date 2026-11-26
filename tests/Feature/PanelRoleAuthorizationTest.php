<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelRoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public static function panelRoles(): array
    {
        return [['administrator'], ['accountant']];
    }

    #[DataProvider('panelRoles')]
    public function test_an_assigned_role_is_eligible_for_the_panel(string $role): void
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);

        $this->assertTrue(Gate::forUser($user)->allows('has-panel-role'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('has-panel-role'));
    }

    public function test_a_guest_and_a_user_without_roles_are_not_eligible(): void
    {
        $this->assertFalse(Gate::allows('has-panel-role'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('has-panel-role'));
    }

    public function test_revoking_the_last_role_removes_eligibility(): void
    {
        $user = User::factory()->create();
        $roles = DB::table('user_roles')->where('user_id', $user->id);
        DB::table('user_roles')->insert([
            ['user_id' => $user->id, 'role' => 'administrator'],
            ['user_id' => $user->id, 'role' => 'accountant'],
        ]);

        (clone $roles)->where('role', 'administrator')->delete();
        $this->assertTrue(Gate::forUser($user)->allows('has-panel-role'));
        $roles->delete();
        $this->assertFalse(Gate::forUser($user)->allows('has-panel-role'));
    }

    public function test_a_role_cannot_be_assigned_twice_to_the_same_user(): void
    {
        $assignment = ['user_id' => User::factory()->create()->id, 'role' => 'administrator'];
        DB::table('user_roles')->insert($assignment);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('user_roles')->insert($assignment);
    }

    public function test_the_database_rejects_unsupported_roles_and_orphan_assignments(): void
    {
        $user = User::factory()->create();

        foreach ([
            ['user_id' => $user->id, 'role' => 'resident'],
            ['user_id' => $user->id + 1, 'role' => 'administrator'],
        ] as $assignment) {
            try {
                DB::table('user_roles')->insert($assignment);
                $this->fail('The database accepted an invalid role assignment.');
            } catch (QueryException) {
                $this->assertDatabaseCount('user_roles', 0);
            }
        }
    }

    public function test_deleting_a_user_removes_their_role_assignments(): void
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => 'accountant']);

        $this->assertTrue($user->delete());
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('user_roles', ['user_id' => $user->id]);
    }
}
