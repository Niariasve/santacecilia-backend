<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResidentPasswordResetCode extends Notification implements ShouldBeEncrypted, ShouldQueue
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
            ->subject('Código para recuperar tu contraseña')
            ->line('Tu código es: '.$this->code)
            ->line('El código caduca en 5 minutos. Si no solicitaste este cambio, ignora este correo.');
    }
}
