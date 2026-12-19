<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PanelLoginCode extends Notification
{
    public function __construct(public readonly string $code)
    {
        $this->locale('es');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->mailer(config('mail.code_mailer'))
            ->subject('Código de acceso al panel')
            ->greeting('Hola')
            ->line('Tu código de un solo uso es: '.$this->code)
            ->line('El código caduca en 5 minutos.')
            ->salutation('Santa Cecilia');
    }
}
