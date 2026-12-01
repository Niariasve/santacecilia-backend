<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Villa;
use App\Notifications\ResidentPasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResidentPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_verified_resident_can_reset_once_and_unknown_emails_receive_the_same_response_shape(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'resident@example.test']);
        $villa = Villa::query()->create(['stage' => '01', 'block' => '01', 'number' => '001']);
        DB::table('villa_ownerships')->insert(['villa_id' => $villa->id, 'user_id' => $user->id, 'started_at' => now()]);

        $base = '/api/v1/auth/password-recovery';
        $unknown = $this->postJson($base.'/challenge', ['email' => 'missing@example.test'])
            ->assertAccepted()->assertJsonStructure(['challenge_id'])->json('challenge_id');
        Notification::assertNothingSent();
        $challenge = $this->postJson($base.'/challenge', ['email' => $user->email])
            ->assertAccepted()->assertJsonStructure(['challenge_id'])->json('challenge_id');
        $otp = Notification::sent(new AnonymousNotifiable(), ResidentPasswordResetCode::class)->sole()->code;
        $input = ['challenge_id' => $challenge, 'otp' => $otp, 'password' => 'new-example123'];
        $this->postJson($base.'/reset', [...$input, 'challenge_id' => $unknown])->assertUnprocessable();
        $this->postJson($base.'/reset', [...$input, 'otp' => $otp === '000000' ? '000001' : '000000'])->assertUnprocessable();
        $this->assertDatabaseHas('resident_password_reset_challenges', ['id' => $challenge, 'failed_attempts' => 1]);
        $this->postJson($base.'/reset', $input)->assertNoContent();
        $this->assertTrue(Hash::check('new-example123', $user->fresh()->password));
        $this->postJson($base.'/reset', $input)->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
