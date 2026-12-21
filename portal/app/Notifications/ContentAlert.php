<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Something new for you": news, events, guidelines and members' publications, sent by each member's preferences. */
class ContentAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $topic,
        public string $title,
        public string $summary,
        public string $url,
        public string $kind,
    ) {}

    public function via(object $notifiable): array
    {
        return array_values(array_filter([
            $notifiable->wantsNotification($this->topic, 'in_app') ? 'database' : null,
            $notifiable->wantsNotification($this->topic, 'email') && $notifiable->hasDeliverableEmail() ? 'mail' : null,
            $notifiable->wantsNotification($this->topic, 'telegram') ? TelegramChannel::class : null,
        ]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->kind.': '.$this->title)
            ->greeting('Dear '.($notifiable->profile?->full_name ?: $notifiable->name).',')
            ->line($this->summary)
            ->action('Read more', $this->url)
            ->line('You can change which updates you receive under Account → Notifications.')
            ->salutation(config('society.short_name'));
    }

    public function toTelegram(object $notifiable): array
    {
        return [$this->kind.': '.$this->title.($this->summary !== '' ? "\n\n".$this->summary : ''), $this->url, 'Read more'];
    }

    public function toArray(object $notifiable): array
    {
        return ['template' => 'content_alert', 'topic' => $this->topic, 'subject' => $this->kind.': '.$this->title, 'body' => $this->summary, 'url' => $this->url];
    }
}
