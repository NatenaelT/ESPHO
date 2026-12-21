<?php

namespace App\Notifications\Channels;

use App\Services\Telegram;
use Illuminate\Notifications\Notification;

class TelegramChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable->telegram_chat_id || ! method_exists($notification, 'toTelegram')) {
            return;
        }
        [$text, $url, $button] = $notification->toTelegram($notifiable) + [null, null, null];
        Telegram::send($notifiable->telegram_chat_id, $text, $url, $button);
    }
}
