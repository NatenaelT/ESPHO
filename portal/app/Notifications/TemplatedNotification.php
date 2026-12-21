<?php

namespace App\Notifications;

use App\Models\NotificationTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sends an administrator-editable template by email and/or in-app message. */
class TemplatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $templateKey,
        public array $vars = [],
        public ?string $actionUrl = null,
        public ?string $actionText = null,
    ) {}

    private function template(): NotificationTemplate
    {
        return NotificationTemplate::where('key', $this->templateKey)->first()
            ?? new NotificationTemplate(['key' => $this->templateKey, 'subject' => ucfirst(str_replace('_', ' ', $this->templateKey)), 'body' => '', 'send_email' => true, 'send_in_app' => true]);
    }

    public function via(object $notifiable): array
    {
        $t = $this->template();

        return array_values(array_filter([$t->send_email ? 'mail' : null, $t->send_in_app ? 'database' : null]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->template();
        $mail = (new MailMessage)->subject($t->render($t->subject, $this->vars))->greeting('Dear '.($this->vars['name'] ?? $notifiable->name).',');
        foreach (preg_split("/\n\s*\n/", $t->render($t->body, $this->vars)) as $para) {
            if (trim($para) !== '') {
                $mail->line(trim($para));
            }
        }
        if ($this->actionUrl) {
            $mail->action($this->actionText ?? 'Open portal', $this->actionUrl);
        }

        return $mail->salutation(config('society.short_name'));
    }

    public function toArray(object $notifiable): array
    {
        $t = $this->template();

        return [
            'template' => $this->templateKey,
            'subject' => $t->render($t->subject, $this->vars),
            'body' => $t->render($t->body, $this->vars),
            'url' => $this->actionUrl,
        ];
    }
}
