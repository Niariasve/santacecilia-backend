<?php

namespace App\Notifications;

use App\Models\Pago;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invoice emailed to the owners of the villa, with the PDF attached (RF-NT-07). */
class FacturaDisponible extends Notification implements ShouldQueue
{
    /** Never send for a change that was rolled back. */
    public bool $afterCommit = true;

    public function __construct(
        public readonly string $periodo,
        public readonly string $villa,
        public readonly string $numero,
        public readonly string $rutaPdf,
        public readonly bool $actualizada,
    ) {
        $this->locale('es');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $archivo = 'factura-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $this->numero).'.pdf';

        return (new MailMessage())
            ->subject($this->actualizada ? "Actualizamos tu factura de {$this->periodo}" : "Tu factura de {$this->periodo} está disponible")
            ->line($this->actualizada
                ? "Corregimos la factura {$this->numero} de {$this->periodo}. Adjuntamos la versión vigente."
                : "Ya está lista la factura {$this->numero} de {$this->periodo}. La adjuntamos en este correo.")
            ->line("Villa: {$this->villa}")
            ->attachFromStorageDisk(Pago::DISK, $this->rutaPdf, $archivo, ['mime' => 'application/pdf'])
            ->salutation('Santa Cecilia');
    }
}
