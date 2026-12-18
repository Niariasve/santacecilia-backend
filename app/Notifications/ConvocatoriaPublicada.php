<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Official call emailed to every resident when it is announced (RF-NT-07). */
class ConvocatoriaPublicada extends Notification implements ShouldQueue
{
    /** Never send for a change that was rolled back. */
    public bool $afterCommit = true;

    public function __construct(
        public readonly string $titulo,
        public readonly string $texto,
        public readonly ?string $fecha,
        public readonly ?string $lugar,
    ) {
        $this->locale('es');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())->subject("Convocatoria: {$this->titulo}")->line($this->texto);
        if ($this->fecha !== null) {
            $mail->line("Fecha: {$this->fecha}");
        }
        if ($this->lugar !== null) {
            $mail->line("Lugar: {$this->lugar}");
        }

        return $mail->salutation('Santa Cecilia');
    }
}
