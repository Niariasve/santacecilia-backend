<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactChangeCode extends Notification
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
            ->subject('Código para verificar tu correo nuevo')
            ->line('Tu código de verificación es: '.$this->code)
            ->line('El código caduca en 5 minutos.')
            ->salutation('Santa Cecilia');
    }
}
