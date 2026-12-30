<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountLinkNotification extends Notification
{
    public function __construct(
        public readonly string $url,
        public readonly string $title,
        private readonly string $message,
        private readonly string $duration,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.' | REPLIKA')
            ->greeting('Halo,')
            ->line($this->message)
            ->action($this->title, $this->url)
            ->line('Tautan ini berlaku selama '.$this->duration.' dan hanya bisa digunakan sekali.')
            ->line('Jika Anda tidak mengenali permintaan ini, abaikan email ini. Jangan bagikan tautan kepada siapa pun.')
            ->salutation('Administrator REPLIKA');
    }
}
