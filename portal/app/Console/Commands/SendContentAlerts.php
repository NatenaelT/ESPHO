<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Post;
use App\Models\Resource;
use App\Models\User;
use App\Notifications\ContentAlert;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Tells members about newly published news, events and knowledge-hub resources,
 * by each member's own channel choices (portal, email, Telegram). Each item is
 * announced once; anything older than three days is never back-filled.
 */
class SendContentAlerts extends Command
{
    protected $signature = 'notify:new-content';

    protected $description = 'Send personalised alerts for newly published content';

    public function handle(): int
    {
        $sources = [
            [Post::class, 'news', fn (Post $p) => [$p->type === 'announcement' ? 'Announcement' : 'News', $p->excerpt, route('news.show', $p->slug)]],
            [Event::class, 'events', fn (Event $e) => ['New event', trim(local_date($e->starts_at, 'j M Y').($e->location ? ' · '.$e->location : '').'. '.$e->summary), route('events.show', $e->slug)]],
            [Resource::class, 'knowledge', fn (Resource $r) => ['New in the knowledge hub', $r->summary, route('resources.show', $r->slug)]],
        ];

        $sent = 0;
        foreach ($sources as [$model, $topic, $describe]) {
            // Never back-fill: anything older than three days is marked as handled.
            $model::query()->whereNull('notified_at')->where('status', 'published')
                ->where(fn ($q) => $q->where('published_at', '<', now()->subDays(3))->orWhere(fn ($w) => $w->whereNull('published_at')->where('created_at', '<', now()->subDays(3))))
                ->update(['notified_at' => now()]);

            /** @var Model $item */
            foreach ($model::live()->whereNull('notified_at')->limit(20)->get() as $item) {
                $item->forceFill(['notified_at' => now()])->saveQuietly();
                [$kind, $summary, $url] = $describe($item);
                $recipients = $this->recipients($item->visibility === 'members');
                Notification::send($recipients, new ContentAlert($topic, $item->title, Str::limit(strip_tags((string) $summary), 280), $url, $kind));
                $sent += $recipients->count();
            }
        }
        if ($sent) {
            $this->info("Queued alerts for {$sent} recipient(s).");
        }

        return self::SUCCESS;
    }

    public static function recipients(bool $membersOnly)
    {
        return User::query()->where('account_state', 'active')->whereNotNull('email_verified_at')
            ->when($membersOnly, fn ($q) => $q->where(fn ($w) => $w->whereHas('membership', fn ($m) => $m->where('status', 'active'))->orWhereHas('roles')))
            ->with('profile')->get();
    }
}
