<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\MediaController;
use App\Models\Post;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Imports the society's own Facebook page posts as news items, with their photos.
 * Uses the official Graph API with the page's access token (FACEBOOK_PAGE_ID /
 * FACEBOOK_PAGE_TOKEN); Facebook does not allow pages to be scraped.
 * Each Facebook post is imported once (matched by its id). Imported posts are
 * never shared back to Facebook.
 */
class ImportFacebookPosts extends Command
{
    protected $signature = 'social:import-facebook {--limit=100 : Most posts to read} {--draft : Import as drafts for review instead of publishing}';

    protected $description = "Import posts from the society's Facebook page as news";

    public function handle(): int
    {
        $pageId = config('services.facebook.page_id');
        $token = config('services.facebook.page_token');
        if (! $pageId || ! $token) {
            $this->error('Facebook is not connected yet: add FACEBOOK_PAGE_ID and FACEBOOK_PAGE_TOKEN to .env.');

            return self::FAILURE;
        }

        $url = 'https://graph.facebook.com/'.config('services.facebook.graph_version').'/'.$pageId.'/posts';
        $params = ['fields' => 'id,message,created_time,permalink_url,full_picture,status_type', 'limit' => 25, 'access_token' => $token];
        $limit = max(1, (int) $this->option('limit'));
        $seen = $created = 0;

        while ($url && $seen < $limit) {
            $r = Http::timeout(30)->get($url, $params);
            if (! $r->successful()) {
                $this->error('Facebook refused the request: '.($r->json('error.message') ?? $r->status()));

                return self::FAILURE;
            }
            foreach ($r->json('data', []) as $fb) {
                if (++$seen > $limit) {
                    break;
                }
                if ($this->import($fb)) {
                    $created++;
                }
            }
            $url = $r->json('paging.next');
            $params = []; // the "next" URL already carries every parameter
        }

        AuditLogger::record('social.facebook_imported', null, ['read' => min($seen, $limit), 'created' => $created]);
        $this->info("Facebook import: {$created} new post(s) imported, ".(min($seen, $limit) - $created).' already imported or without text.');

        return self::SUCCESS;
    }

    private function import(array $fb): bool
    {
        $message = trim((string) ($fb['message'] ?? ''));
        if ($message === '' || Post::where('external_id', 'fb:'.$fb['id'])->exists()) {
            return false;
        }

        $lines = preg_split('/\R/', $message);
        $first = trim(preg_replace('/[#*_`>]+/', '', $lines[0] ?? ''));
        $title = Str::limit($first !== '' ? $first : 'Update from Facebook', 120);
        $publishedAt = \Illuminate\Support\Carbon::parse($fb['created_time'] ?? now());

        $post = new Post([
            'type' => 'news', 'title' => $title, 'locale' => 'en',
            'excerpt' => Str::limit(preg_replace('/\s+/', ' ', $message), 280),
            'body' => $this->markdown($message).(! empty($fb['permalink_url']) ? "\n\n[See the original post on Facebook]({$fb['permalink_url']})" : ''),
            'status' => $this->option('draft') ? 'draft' : 'published', 'visibility' => 'public',
            'published_at' => $publishedAt, 'source' => 'facebook', 'external_id' => 'fb:'.$fb['id'],
            'external_url' => $fb['permalink_url'] ?? null, 'notified_at' => now(),
        ]);
        $post->slug = Post::uniqueSlug($title.' '.$publishedAt->format('Y m d'));
        $post->forceFill(['shared_at' => now()]); // never share an imported post back

        if (! empty($fb['full_picture']) && ($media = $this->downloadImage($fb['full_picture'], $title))) {
            $post->cover_media_id = $media->id;
        }
        $post->save();

        return true;
    }

    /** Facebook text is plain: escape Markdown characters, keep paragraphs and line breaks. */
    private function markdown(string $text): string
    {
        $text = preg_replace('/([\\\\`*_{}\[\]<>#|])/', '\\\\$1', $text);

        return preg_replace('/(?<!\n)\n(?!\n)/', "  \n", $text);
    }

    private function downloadImage(string $url, string $alt)
    {
        try {
            $r = Http::timeout(30)->get($url);
            $type = (string) $r->header('Content-Type');
            if (! $r->successful() || ! str_starts_with($type, 'image/') || strlen($r->body()) > 15 * 1024 * 1024) {
                return null;
            }
            $ext = str_contains($type, 'png') ? 'png' : (str_contains($type, 'webp') ? 'webp' : 'jpg');
            $tmp = tempnam(sys_get_temp_dir(), 'fb').'.'.$ext;
            file_put_contents($tmp, $r->body());
            $file = new UploadedFile($tmp, 'facebook-'.Str::random(6).'.'.$ext, $type, null, true);

            return MediaController::storeImage($file, $alt, null);
        } catch (\Throwable $e) {
            $this->warn('Image skipped: '.$e->getMessage());

            return null;
        }
    }
}
