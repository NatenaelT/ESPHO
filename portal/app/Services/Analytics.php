<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Daily, cookie-free visit counting. Never stores IP addresses or user agents. */
class Analytics
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|telegrambot|whatsapp|preview|monitor|curl|wget|python|headless|lighthouse/i';

    /** Referrer host fragments → friendly source name. Social networks first. */
    public const SOURCES = [
        'facebook' => 'Facebook', 'fb.me' => 'Facebook', 'fb.com' => 'Facebook',
        't.me' => 'Telegram', 'telegram' => 'Telegram',
        'linkedin' => 'LinkedIn', 'lnkd.in' => 'LinkedIn',
        'twitter' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 't.co' => 'X (Twitter)',
        'instagram' => 'Instagram', 'youtube' => 'YouTube', 'youtu.be' => 'YouTube',
        'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'wa.me' => 'WhatsApp',
        'google' => 'Google search', 'bing' => 'Bing search', 'duckduckgo' => 'DuckDuckGo',
        'espho.org' => 'espho.org (main site)',
    ];

    public const SOCIAL = ['Facebook', 'Telegram', 'LinkedIn', 'X (Twitter)', 'Instagram', 'YouTube', 'TikTok', 'WhatsApp'];

    public static function shouldTrack(Request $request, int $status, ?string $contentType): bool
    {
        if (! $request->isMethod('GET') || $status !== 200 || ! str_contains((string) $contentType, 'text/html')) {
            return false;
        }
        if ($request->is('admin', 'admin/*', 'livewire/*', 'up', 'payments/*') || $request->ajax() || $request->prefetch()) {
            return false;
        }

        return ! preg_match(self::BOTS, (string) $request->userAgent());
    }

    public static function record(Request $request): void
    {
        $day = now(config('society.timezone'))->toDateString();
        $path = '/'.ltrim(substr($request->path(), 0, 180), '/');
        $path = $request->is('account', 'account/*') ? '/account (member area)' : $path;

        DB::table('analytics_pages')->upsert([['day' => $day, 'path' => $path, 'views' => 1]], ['day', 'path'], ['views' => DB::raw('views + 1')]);

        $visitor = hash('sha256', $day.'|'.$request->ip().'|'.$request->userAgent().'|'.config('app.key'));
        $isNew = DB::table('analytics_visitors')->insertOrIgnore(['day' => $day, 'visitor' => $visitor, 'signed_in' => (bool) $request->user()]) > 0;

        $source = self::source($request);
        if ($source && ($isNew || $request->query('utm_source'))) {
            DB::table('analytics_sources')->upsert([['day' => $day, 'source' => $source, 'visits' => 1]], ['day', 'source'], ['visits' => DB::raw('visits + 1')]);
        } elseif ($isNew) {
            DB::table('analytics_sources')->upsert([['day' => $day, 'source' => 'Direct / unknown', 'visits' => 1]], ['day', 'source'], ['visits' => DB::raw('visits + 1')]);
        }
    }

    public static function source(Request $request): ?string
    {
        if ($utm = $request->query('utm_source')) {
            $utm = strtolower(substr((string) $utm, 0, 40));
            foreach (self::SOURCES as $needle => $name) {
                if (str_contains($utm, rtrim($needle, '.'))) {
                    return $name;
                }
            }

            return ucfirst($utm);
        }
        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        if ($host === '' || $host === $request->getHost()) {
            return null;
        }
        foreach (self::SOURCES as $needle => $name) {
            if (str_contains($host, $needle)) {
                return $name;
            }
        }

        return substr(preg_replace('/^www\./', '', $host), 0, 60);
    }
}
