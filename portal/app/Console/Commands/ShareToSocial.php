<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Post;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Shares newly published public news and events to the society's Telegram
 * channel and Facebook page (whichever are configured). Each item is shared
 * once; items published more than two days ago are never back-filled.
 */
class ShareToSocial extends Command
{
    protected $signature = 'social:share-due {--dry-run}';

    protected $description = 'Post newly published public news and events to Telegram / Facebook';

    public function handle(): int
    {
        $telegram = config('services.telegram.bot_token') && config('services.telegram.channel');
        $facebook = config('services.facebook.page_id') && config('services.facebook.page_token');
        if (! $telegram && ! $facebook) {
            return self::SUCCESS;
        }

        $items = collect([Post::class, Event::class])->flatMap(fn (string $m) => $m::live()->where('visibility', 'public')
            ->whereNull('shared_at')->whereNotNull('publisher_id')->when($m === Post::class, fn ($q) => $q->whereNull('source'))->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '>=', now()->subDays(2)))
            ->where('created_at', '>=', now()->subDays(2))->limit(10)->get());

        foreach ($items as $item) {
            [$text, $url] = $this->message($item);
            if ($this->option('dry-run')) {
                $this->line($text."\n\n".$url);

                continue;
            }
            $ok = [];
            if ($telegram) {
                $r = Http::timeout(15)->asForm()->post('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/sendMessage', [
                    'chat_id' => config('services.telegram.channel'), 'text' => $text."\n\n".$url.'?utm_source=telegram',
                ]);
                $ok['telegram'] = $r->successful();
            }
            if ($facebook) {
                $r = Http::timeout(15)->asForm()->post('https://graph.facebook.com/'.config('services.facebook.graph_version').'/'.config('services.facebook.page_id').'/feed', [
                    'message' => $text, 'link' => $url.'?utm_source=facebook', 'access_token' => config('services.facebook.page_token'),
                ]);
                $ok['facebook'] = $r->successful();
            }
            if (in_array(true, $ok, true)) {
                $item->forceFill(['shared_at' => now()])->saveQuietly();
            }
            AuditLogger::record('content.shared', $item, ['channels' => $ok]);
        }

        return self::SUCCESS;
    }

    private function message(Post|Event $item): array
    {
        $isEvent = $item instanceof Event;
        $url = $isEvent ? route('events.show', $item->slug) : route('news.show', $item->slug);
        $summary = Str::limit(strip_tags($isEvent ? ($item->summary ?? '') : ($item->excerpt ?? '')), 280);
        $when = $isEvent ? "\n".local_date($item->starts_at, 'j M Y, H:i').($item->location ? ' · '.$item->location : '') : '';

        return [trim(($isEvent ? '📅 ' : '📰 ').$item->title.$when."\n\n".$summary), $url];
    }
}
