<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\InboxNotifikasi;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class FileNotificationChannel
{
    public function __construct(private InboxNotifikasi $inbox)
    {
    }

    public function send(User $notifiable, Notification $notification): void
    {
        $data = $notification->toArray($notifiable);

        // Notifications from a failed transfer or top-up must not reach the inbox.
        DB::afterCommit(fn () => $this->inbox->push($notifiable, $notification->id, $data));
    }
}
