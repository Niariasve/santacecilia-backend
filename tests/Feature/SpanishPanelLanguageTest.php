<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PanelLoginCode;
use Tests\TestCase;

class SpanishPanelLanguageTest extends TestCase
{
    public function test_the_public_home_and_panel_login_are_in_spanish(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="es"', false)->assertSeeText('Acceder al panel');
        $this->get('/panel/login')->assertOk()->assertSee('lang="es"', false)->assertSeeText('Contraseña');
    }

    public function test_the_panel_code_email_is_written_in_spanish(): void
    {
        $message = (new PanelLoginCode('123456'))->toMail(new User());

        $this->assertSame('Código de acceso al panel', $message->subject);
        $this->assertContains('Tu código de un solo uso es: 123456', $message->introLines);
    }

    public function test_the_panel_login_explains_the_current_step(): void
    {
        $this->get('/panel/login')->assertOk()
            ->assertSeeText('Paso 1 de 2')
            ->assertDontSeeText('Paso 2 de 2')
            ->assertDontSee('autocomplete="one-time-code"', false);

        $this->withSession(['panel_login_challenge_id' => 'pending'])->get('/panel/login')->assertOk()
            ->assertSeeText('Paso 2 de 2')
            ->assertSeeInOrder(['autocomplete="one-time-code"', 'autocomplete="current-password"'], false)
            ->assertSeeText('Volver a ingresar mis credenciales');
    }

    public function test_panel_login_errors_are_linked_to_their_fields(): void
    {
        $this->withSession(['panel_login_challenge_id' => 'pending'])
            ->followingRedirects()->post('/panel/login/code', ['code' => 'invalid'])->assertOk()
            ->assertSee('aria-describedby="login-hint login-code-error"', false)
            ->assertSee('id="login-code-error"', false);

        $this->from('/panel/login')
            ->followingRedirects()->post('/panel/login', ['email' => 'invalid', 'password' => ''])->assertOk()
            ->assertSee('aria-describedby="login-email-error"', false)
            ->assertSee('aria-describedby="login-password-error"', false)
            ->assertSee('id="login-email-error"', false)
            ->assertSee('id="login-password-error"', false);
    }
}
