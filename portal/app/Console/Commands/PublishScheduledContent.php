<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Apply scheduled unpublish times and refresh cached navigation';

    public function handle(): int
    {
        $n = 0;
        foreach ([Page::class, Post::class, Event::class, Resource::class] as $model) {
            $n += $model::where('status', 'published')->whereNotNull('unpublish_at')->where('unpublish_at', '<=', now())->update(['status' => 'unpublished']);
        }
        Cache::forget('nav:pages');
        $this->info("Unpublished {$n} item(s).");

        return self::SUCCESS;
    }
}
