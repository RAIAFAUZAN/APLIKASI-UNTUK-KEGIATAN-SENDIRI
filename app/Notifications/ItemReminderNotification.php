<?php

namespace App\Notifications;

use App\Models\ProductivityItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItemReminderNotification extends Notification implements ShouldQueue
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
            ->subject('Pengingat: '.$this->item->title)
            ->greeting('Hai '.$notifiable->name)
            ->line('Ini pengingat untuk: '.$this->item->title)
            ->line($this->item->description ?: '')
            ->line('Waktu: '.$this->item->notify_at?->format('d M Y H:i'))
            ->action('Buka dashboard', $url)
            ->line('Terima kasih.');
    }
}
