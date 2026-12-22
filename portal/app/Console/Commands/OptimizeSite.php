<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\ImageShrinker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Daily housekeeping so the site stays fast on shared hosting:
 * clears expired data, keeps logs to a sensible size, shrinks oversized
 * pictures, optimises database tables and rebuilds Laravel's caches.
 * Safe to run at any time; every step is bounded and failures are reported, not thrown.
 */
class OptimizeSite extends Command
{
    protected $signature = 'site:optimize {--no-cache-rebuild : Skip rebuilding the config/route/view caches}';

    protected $description = 'Daily clean-up and speed optimisation';

    private array $report = [];

    public function handle(): int
    {
        $started = microtime(true);
        $lifetime = (int) config('session.lifetime', 120);
        $keepDays = (int) config('society.log_retention_days', 180);

        $this->step('Expired sign-in sessions removed', function () use ($lifetime) {
            if (config('session.driver') !== 'database' || ! Schema::hasTable('sessions')) {
                return 'skipped (sessions are not stored in the database)';
            }

            return DB::table('sessions')->where('last_activity', '<', now()->subMinutes($lifetime)->getTimestamp())->delete();
        });

        $this->step('Device log entries marked as expired', function () use ($lifetime) {
            $q = DB::table('user_sessions')->whereNull('ended_at')->where('last_seen_at', '<', now()->subMinutes($lifetime));
            if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
                // Only when Laravel's own session is gone: that session can never come back.
                $q->whereNotIn('session_id', DB::table('sessions')->select('id'));
            }

            return $q->update(['ended_at' => now(), 'end_reason' => 'expired', 'updated_at' => now()]);
        });

        $this->step("Sign-in history older than {$keepDays} days removed", fn () => DB::table('user_sessions')->whereNotNull('ended_at')->where('ended_at', '<', now()->subDays($keepDays))->delete()
            + DB::table('login_failures')->where('created_at', '<', now()->subDays($keepDays))->delete());

        $this->step('Expired password-reset links removed', fn () => Schema::hasTable('password_reset_tokens')
            ? DB::table('password_reset_tokens')->where('created_at', '<', now()->subMinutes((int) config('auth.passwords.users.expire', 60)))->delete() : 0);

        $this->step('Expired cache entries removed', function () {
            if (config('cache.default') !== 'database' || ! Schema::hasTable('cache')) {
                return 'skipped';
            }

            return DB::table('cache')->where('expiration', '<', now()->getTimestamp())->delete()
                + (Schema::hasTable('cache_locks') ? DB::table('cache_locks')->where('expiration', '<', now()->getTimestamp())->delete() : 0);
        });

        $this->step('Old failed background jobs removed', fn () => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))->delete() : 0);

        $this->step('Visitor statistics older than 13 months removed', function () {
            $before = now()->subMonths(13)->toDateString();
            $n = 0;
            foreach (['analytics_pages', 'analytics_visitors', 'analytics_sources'] as $t) {
                if (Schema::hasTable($t)) {
                    $n += DB::table($t)->where('day', '<', $before)->delete();
                }
            }

            return $n;
        });

        $this->step('Temporary files removed', function () {
            $n = 0;
            foreach (['tmp', 'livewire-tmp', 'private/tmp'] as $dir) {
                $disk = Storage::disk('local');
                if (! $disk->exists($dir)) {
                    continue;
                }
                foreach ($disk->allFiles($dir) as $f) {
                    if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                        $disk->delete($f);
                        $n++;
                    }
                }
            }
            foreach (glob(storage_path('logs/*.log')) ?: [] as $log) {
                if (filemtime($log) < now()->subDays(14)->getTimestamp()) {
                    @unlink($log) && $n++;
                } elseif (filesize($log) > 20 * 1024 * 1024) {
                    // Keep the newest 2 MB of a runaway log.
                    $fh = fopen($log, 'r');
                    fseek($fh, -2 * 1024 * 1024, SEEK_END);
                    $tail = stream_get_contents($fh);
                    fclose($fh);
                    file_put_contents($log, $tail);
                    $n++;
                }
            }

            return $n;
        });

        $this->step('Oversized pictures shrunk', function () {
            $n = 0;
            $saved = 0;
            // Walk through the library 60 pictures a day, then start again.
            $after = (int) Cache::get('site:optimize:media_after', 0);
            $batch = Media::where('mime', 'like', 'image/%')->where('size_bytes', '>', 400 * 1024)->where('id', '>', $after)->orderBy('id')->limit(60)->get();
            Cache::forever('site:optimize:media_after', $batch->count() < 60 ? 0 : $batch->last()->id);
            $batch->each(function (Media $m) use (&$n, &$saved) {
                $disk = Storage::disk($m->disk);
                if (! method_exists($disk, 'path') || ! $disk->exists($m->path)) {
                    return;
                }
                $path = $disk->path($m->path);
                $before = filesize($path);
                if (ImageShrinker::shrinkPath($path, 2000, 82, onlyIfLarger: true)) {
                    clearstatcache(true, $path);
                    $after = filesize($path);
                    $m->forceFill(['size_bytes' => $after])->saveQuietly();
                    $saved += max(0, $before - $after);
                    $n++;
                }
            });

            return $n ? $n.' ('.round($saved / 1024 / 1024, 1).' MB saved)' : 0;
        });

        $this->step('Database tables optimised', function () {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA optimize');

                return 'done (SQLite)';
            }
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $tables = array_map(fn ($t) => (array) $t, DB::select('SHOW TABLE STATUS WHERE Data_free > 0'));
                foreach ($tables as $t) {
                    DB::statement('OPTIMIZE TABLE `'.str_replace('`', '', $t['Name']).'`');
                }

                return count($tables).' table(s)';
            }

            return 'skipped';
        });

        $this->step('Speed caches rebuilt', function () {
            if ($this->option('no-cache-rebuild')) {
                return 'skipped (--no-cache-rebuild)';
            }
            if (! app()->isProduction()) {
                return 'skipped (not production)';
            }
            foreach (['config:cache', 'route:cache', 'view:cache', 'event:cache'] as $c) {
                Artisan::call($c);
            }
            Cache::forget('menus:all');

            return 'config, routes, views, events';
        });

        $result = ['ran_at' => now()->toIso8601String(), 'seconds' => round(microtime(true) - $started, 1), 'steps' => $this->report];
        Cache::forever('site:optimize:last', $result);

        $this->table(['Step', 'Result'], collect($this->report)->map(fn ($r) => [$r['label'], $r['result']])->all());

        return self::SUCCESS;
    }

    private function step(string $label, \Closure $fn): void
    {
        try {
            $r = $fn();
            $this->report[] = ['label' => $label, 'result' => is_int($r) ? number_format($r) : (string) $r, 'ok' => true];
        } catch (\Throwable $e) {
            report($e);
            $this->report[] = ['label' => $label, 'result' => 'failed: '.class_basename($e), 'ok' => false];
        }
    }
}
