<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Models\Villa;
use App\Notifications\VillaInvitationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PanelVillaInvitationMailTest extends TestCase
{
    use RefreshDatabase;

    private const CONTACT = ['name' => 'Example Resident', 'phone' => '0000000000', 'email' => 'resident@example.test', 'delivery' => 'email'];

    public function test_email_and_resend_use_the_same_code_recipient_and_expiration(): void
    {
        Notification::fake();
        [$villa, $url] = $this->signIn();

        $this->post($url, self::CONTACT)->assertRedirect("/panel/villas/{$villa->id}")
            ->assertSessionHas('status', 'Invitación enviada por correo electrónico.');
        $before = DB::table('villa_invitations')->sole();
        $code = Crypt::decryptString($before->encrypted_code);

        $this->get("/panel/villas/{$villa->id}")->assertSeeText('Reenviar por correo')->assertDontSeeText($code);
        $this->post("$url/resend", ['email' => 'override@example.test'])
            ->assertSessionHas('status', 'Invitación reenviada por correo electrónico.');
        Notification::assertSentOnDemandTimes(VillaInvitationCode::class, 2);
        $matching = Notification::sent(
            new AnonymousNotifiable(),
            VillaInvitationCode::class,
            fn ($notice, $channels, $recipient) => $recipient->routes['mail'] === self::CONTACT['email']
                && $notice->code === $code && $notice->expiresAt === $before->expires_at
        );
        $this->assertCount(2, $matching);
        $this->assertEquals($before, DB::table('villa_invitations')->sole());
    }

    public function test_a_mail_failure_keeps_the_invitation_pending_without_claiming_success(): void
    {
        [$villa, $url] = $this->signIn();
        Notification::partialMock()->shouldReceive('sendNow')->once()->andThrow(new TransportException('Unavailable.'));

        $this->post($url, self::CONTACT)->assertRedirect("/panel/villas/{$villa->id}")
            ->assertSessionMissing('status')->assertSessionHasErrors('delivery');
        $this->assertDatabaseHas('villa_invitations', ['villa_id' => $villa->id, 'consumed_at' => null]);

        $pending = DB::table('villa_invitations')->sole();
        $code = Crypt::decryptString($pending->encrypted_code);
        Notification::fake();
        $this->post("$url/resend")->assertSessionHas('status', 'Invitación reenviada por correo electrónico.');
        Notification::assertSentOnDemand(VillaInvitationCode::class, fn ($notice, $channels, $recipient) =>
            $notice->code === $code && $notice->expiresAt === $pending->expires_at
            && $recipient->routes['mail'] === self::CONTACT['email']);
        $this->assertEquals($pending, DB::table('villa_invitations')->sole());
    }

    public function test_expired_or_consumed_invitations_and_owned_villas_cannot_be_resent(): void
    {
        Notification::fake();
        [$villa, $url] = $this->signIn();
        $this->post($url, [...self::CONTACT, 'delivery' => 'physical'])->assertCreated();
        $this->assertDatabaseCount('villa_invitations', 1);
        $invitation = DB::table('villa_invitations')->where('villa_id', $villa->id);
        $invitation->update(['expires_at' => now()]);
        $this->post("$url/resend")->assertSessionHasErrors('delivery');
        $invitation->update(['expires_at' => now()->addDay(), 'consumed_at' => now()]);
        $this->post("$url/resend")->assertSessionHasErrors('delivery');
        $invitation->update(['consumed_at' => null]);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => User::factory()->create()->id, 'started_at' => now()]);
        $this->post("$url/resend")->assertSessionHasErrors('delivery');
        Notification::assertNothingSent();
    }

    public function test_an_accountant_cannot_trigger_email_or_resend(): void
    {
        Notification::fake();
        [, $url] = $this->signIn('accountant');

        $this->post($url, self::CONTACT)->assertForbidden();
        $this->post("$url/resend")->assertForbidden();
        Notification::assertNothingSent();
        $this->assertDatabaseCount('villa_invitations', 0);
    }

    private function signIn(string $role = 'administrator'): array
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role' => $role]);
        $this->actingAs($user, 'web')->withSession([ExpireIdlePanelSession::LAST_ACTIVITY => now()->timestamp]);
        $villa = Villa::query()->create(['stage' => '02', 'block' => '007', 'number' => '001']);

        return [$villa, "/panel/villas/{$villa->id}/invitations"];
    }
}
