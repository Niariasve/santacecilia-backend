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
}
