<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Models\Villa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelVillaInvitationTest extends TestCase
{
    use RefreshDatabase;

    private const CONTACT = ['name' => 'Example Resident', 'phone' => '0000000000', 'email' => 'resident@example.test'];

    public function test_an_administrator_issues_a_seven_day_invitation_for_physical_delivery(): void
    {
        $this->freezeTime();
        $admin = $this->signIn('administrator');
        $villa = $this->villa();
        $detail = "/panel/villas/{$villa->id}";
        $url = "$detail/invitations";

        $this->get($detail)->assertOk()->assertSeeText('Sin registrar')->assertSeeText('Invitar al propietario');
        $this->get("$url/create")->assertOk()->assertSeeText('Entrega física');
        $response = $this->post($url, self::CONTACT)->assertCreated()->assertSeeText('Código de invitación');
        $invitation = DB::table('villa_invitations')->sole();
        $code = Crypt::decryptString($invitation->encrypted_code);

        $this->assertMatchesRegularExpression('/\A[A-HJ-NP-Z2-9]{6}\z/', $code);
        $response->assertSeeText($code);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertNotSame($code, $invitation->encrypted_code);
        $this->assertSame(hash('sha256', $code), $invitation->code_hash);
        $this->assertSame(now()->addDays(7)->toDateTimeString(), $invitation->expires_at);
        $this->assertSame($admin->id, $invitation->created_by);
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, ...self::CONTACT]);
        $this->get('/panel/villas')->assertOk()->assertSeeText('Invitación pendiente')->assertDontSeeText($code);

        $this->from("$url/create")->post($url, self::CONTACT)->assertSessionHasErrors('villa');
        $this->assertDatabaseCount('villa_invitations', 1);

        $this->travel(7)->days();
        $this->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
        $this->get($detail)->assertOk()->assertSeeText('Sin registrar');
        $this->post($url, self::CONTACT)->assertCreated();
        $this->assertDatabaseCount('villa_invitations', 2);
    }

    public function test_a_villa_with_an_active_owner_cannot_be_invited(): void
    {
        $this->signIn('administrator');
        $villa = $this->villa();
        DB::table('villa_ownerships')->insert([
            'villa_id' => $villa->id, 'user_id' => User::factory()->create()->id, 'started_at' => now(),
        ]);

        $this->get('/panel/villas')->assertOk()->assertSeeText('Registrada');
        $this->from("/panel/villas/{$villa->id}")->post("/panel/villas/{$villa->id}/invitations", self::CONTACT)
            ->assertSessionHasErrors('villa');
        $this->assertDatabaseCount('villa_invitations', 0);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::transaction(fn () => DB::table('villa_ownerships')->insert([
            'villa_id' => $villa->id, 'user_id' => User::factory()->create()->id, 'started_at' => now(),
        ]));
    }

    public function test_an_accountant_cannot_open_or_submit_the_invitation_form(): void
    {
        $this->signIn('accountant');
        $villa = $this->villa();
        $url = "/panel/villas/{$villa->id}/invitations";

        $this->get("$url/create")->assertForbidden();
        $this->post($url, self::CONTACT)->assertForbidden();
        $this->assertDatabaseCount('villa_invitations', 0);
    }

    public function test_revoking_the_administrator_role_prevents_issuing_an_invitation(): void
    {
        $admin = $this->signIn('administrator');
        $villa = $this->villa();
        $url = "/panel/villas/{$villa->id}/invitations";
        DB::table('user_roles')->where('user_id', $admin->id)->delete();

        $this->get("$url/create")->assertForbidden();
        $this->post($url, self::CONTACT)->assertForbidden();
        $this->assertDatabaseCount('villa_invitations', 0);
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);

        return $user;
    }

    private function villa(): Villa
    {
        return Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);
    }
}
