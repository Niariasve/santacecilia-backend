<?php

namespace Tests\Feature;

use App\Notifications\ContactChangeCode;
use App\Notifications\PanelLoginCode;
use App\Notifications\ResidentPasswordResetCode;
use App\Notifications\ResidentRegistrationCode;
use App\Notifications\SolicitudDatosPersonales;
use App\Notifications\VillaInvitationCode;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;
use Symfony\Component\Mailer\Exception\IncompleteDsnException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Tests\TestCase;

class BrevoMailerTest extends TestCase
{
    public function test_brevo_mailer_uses_the_brevo_http_api(): void
    {
        config(['services.brevo.key' => 'test-key']);

        $this->assertInstanceOf(BrevoApiTransport::class, Mail::mailer('brevo')->getSymfonyTransport());
    }

    public function test_brevo_mailer_requires_an_api_key(): void
    {
        config(['services.brevo.key' => null]);

        $this->expectException(IncompleteDsnException::class);
        Mail::mailer('brevo')->getSymfonyTransport();
    }

    public function test_code_mail_is_sent_through_brevo_with_the_configured_sender(): void
    {
        $requests = [];
        $this->app->instance(HttpClientInterface::class, new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = compact('method', 'url', 'options');

            return new JsonMockResponse(['messageId' => '<test@example.test>'], ['http_code' => 201]);
        }));
        config([
            'services.brevo.key' => 'test-key',
            'mail.code_mailer' => 'brevo',
            'mail.from.address' => 'sender@example.test',
        ]);

        Notification::route('mail', 'resident@example.test')->notify(new PanelLoginCode('123456'));

        $this->assertCount(1, $requests);
        $this->assertSame('POST', $requests[0]['method']);
        $this->assertSame('https://api.brevo.com/v3/smtp/email', $requests[0]['url']);
        $this->assertContains('api-key: test-key', $requests[0]['options']['headers']);
        $body = json_decode($requests[0]['options']['body'], true);
        $this->assertSame('sender@example.test', $body['sender']['email']);
        $this->assertSame([['email' => 'resident@example.test']], $body['to']);
        $this->assertSame('Código de acceso al panel', $body['subject']);
        $this->assertStringContainsString('123456', $body['htmlContent']);
    }

    #[DataProvider('codeNotifications')]
    public function test_code_notifications_use_the_code_mailer(BaseNotification $notification): void
    {
        config(['mail.code_mailer' => 'brevo']);

        $this->assertSame('brevo', $notification->toMail(new AnonymousNotifiable())->mailer);
    }

    public static function codeNotifications(): array
    {
        return [
            'panel access' => [new PanelLoginCode('123456')],
            'signup' => [new ResidentRegistrationCode('123456')],
            'recovery' => [new ResidentPasswordResetCode('123456')],
            'contact change' => [new ContactChangeCode('123456')],
            'invitation' => [new VillaInvitationCode('ABC123', '2026-12-26')],
            'personal data request' => [new SolicitudDatosPersonales('acceso', null, 'Example Resident', 'resident@example.test', null, null)],
        ];
    }
}
