<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PanelLoginCode extends Notification
{
    public function __construct(public readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->mailer('smtp')
            ->subject('Panel sign-in code')
            ->line('Your one-time code is: '.$this->code)
            ->line('The code expires in 5 minutes.');
    }
}
