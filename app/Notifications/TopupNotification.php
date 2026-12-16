<?php

namespace App\Notifications;

use App\Notifications\Channels\FileNotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TopupNotification extends Notification
{
    use Queueable;

    protected $data;

    /**
     * Create a new notification instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [FileNotificationChannel::class];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'topup',
            'title' => $this->data['title'] ?? 'Top-up Saldo',
            'message' => $this->data['message'],
            'amount' => $this->data['amount'],
            'no_polisi' => $this->data['no_polisi'] ?? null,
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
