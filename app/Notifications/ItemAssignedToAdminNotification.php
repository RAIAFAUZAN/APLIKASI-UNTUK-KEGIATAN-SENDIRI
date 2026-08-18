<?php

namespace App\Notifications;

use App\Models\ProductivityItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItemAssignedToAdminNotification extends Notification
{
    use Queueable;

    private ProductivityItem $item;

    public function __construct(ProductivityItem $item)
    {
        $this->item = $item;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url(route('dashboard'));

        return (new MailMessage)
            ->subject('Tugas baru dikirim oleh user: '.$this->item->title)
            ->greeting('Halo '.$notifiable->name)
            ->line('Seorang user telah mengirim tugas untuk ditinjau:')
            ->line($this->item->title)
            ->line($this->item->description ?: '')
            ->action('Buka dashboard admin', $url)
            ->line('Silakan tinjau tugas ini.');
    }
}
