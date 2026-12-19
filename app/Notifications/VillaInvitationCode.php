<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VillaInvitationCode extends Notification
{
    public function __construct(public readonly string $code, public readonly string $expiresAt)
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
            ->subject('Invitación para registrar tu villa')
            ->greeting('Hola')
            ->line('Tu código de invitación es: '.$this->code)
            ->line('Fecha de vencimiento (UTC): '.$this->expiresAt)
            ->salutation('Santa Cecilia');
    }
}
