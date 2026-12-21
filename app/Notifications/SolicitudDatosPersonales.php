<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A resident's request about their personal data, handled by the administration outside the app (RF-AU-03). */
class SolicitudDatosPersonales extends Notification
{
    public const TIPOS = [
        'acceso' => 'acceso',
        'rectificacion' => 'rectificación',
        'eliminacion' => 'eliminación',
        'oposicion' => 'oposición',
    ];

    public function __construct(
        public readonly string $tipo,
        public readonly ?string $detalle,
        public readonly string $nombre,
        public readonly ?string $correo,
        public readonly ?string $telefono,
        public readonly ?string $cedula,
    ) {
        $this->locale('es');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tipo = self::TIPOS[$this->tipo];
        $message = (new MailMessage())
            ->mailer(config('mail.code_mailer'))
            ->subject("Solicitud de {$tipo} de datos personales")
            ->line("Un residente pidió el derecho de {$tipo} sobre sus datos personales.")
            ->line("Nombre: {$this->nombre}")
            ->line('Cédula: '.($this->cedula ?? 'no registrada'))
            ->line('Correo: '.($this->correo ?? 'no registrado'))
            ->line('Teléfono: '.($this->telefono ?? 'no registrado'))
            ->line('Detalle: '.($this->detalle ?? 'sin detalle'))
            ->salutation('Santa Cecilia');

        return $this->correo === null ? $message : $message->replyTo($this->correo);
    }
}
