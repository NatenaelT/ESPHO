<?php

namespace App\Jobs;

use App\Models\UserSession;
use App\Services\Notifier;
use App\Support\Device;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Looks up the approximate place of a sign-in and emails the person about a new device or place. */
class LocateSignIn implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $sessionId, public bool $alert = true) {}

    public function handle(): void
    {
        $s = UserSession::with('user')->find($this->sessionId);
        if (! $s || ! $s->user) {
            return;
        }
        $geo = self::lookup((string) $s->ip);
        if ($geo) {
            $s->fill(array_filter($geo, fn ($v) => $v !== null && $v !== ''));
        }
        if ($s->country_code) {
            $known = UserSession::where('user_id', $s->user_id)->where('id', '!=', $s->id)->whereNotNull('country_code')->pluck('country_code')->unique();
            $s->is_new_location = $known->isNotEmpty() && ! $known->contains($s->country_code);
        }
        $s->save();

        if ($this->alert && ($s->is_new_device || $s->is_new_location)) {
            Notifier::send($s->user, 'security_new_signin', [
                'device' => $s->deviceLabel(),
                'location' => $s->locationLabel(),
                'time' => local_date($s->logged_in_at, 'j M Y, H:i').' (EAT)',
                'ip' => $s->ip,
            ], route('member.sessions'), 'Review devices');
        }
    }

    /** ['country_code', 'country', 'region', 'city'] or null. Results are cached per IP for a week. */
    public static function lookup(string $ip): ?array
    {
        if ($ip === '' || Device::isPrivateIp($ip) || config('services.geoip.provider') !== 'ipwho') {
            return null;
        }

        return Cache::remember('geoip:'.sha1($ip), now()->addDays(7), function () use ($ip) {
            try {
                $r = Http::timeout((int) config('services.geoip.timeout', 4))->acceptJson()
                    ->get('https://ipwho.is/'.rawurlencode($ip), ['fields' => 'success,country,country_code,region,city']);
                $j = $r->json();
                if (! $r->ok() || ! ($j['success'] ?? false)) {
                    return null;
                }

                return [
                    'country_code' => strtoupper(substr((string) ($j['country_code'] ?? ''), 0, 2)) ?: null,
                    'country' => mb_substr((string) ($j['country'] ?? ''), 0, 80) ?: null,
                    'region' => mb_substr((string) ($j['region'] ?? ''), 0, 80) ?: null,
                    'city' => mb_substr((string) ($j['city'] ?? ''), 0, 80) ?: null,
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }
}
