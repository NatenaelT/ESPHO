<?php

namespace App\Services;

use App\Jobs\LocateSignIn;
use App\Models\LoginFailure;
use App\Models\User;
use App\Models\UserSession;
use App\Support\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Records every sign-in with its device and approximate place, and lets people end sessions. */
class SessionTracker
{
    public const DEVICE_COOKIE = 'espho_device';

    public static function deviceHash(Request $request): string
    {
        $id = $request->cookie(self::DEVICE_COOKIE);
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9]{32}$/', $id)) {
            $id = Str::random(32);
            Cookie::queue(Cookie::make(self::DEVICE_COOKIE, $id, 60 * 24 * 365 * 5, null, null, null, true, false, 'lax'));
        }

        return hash('sha256', $id);
    }

    /** Called after a successful sign-in (session already regenerated). */
    public static function start(User $user, Request $request, bool $alert = true): UserSession
    {
        $hash = self::deviceHash($request);
        $seenDevice = UserSession::where('user_id', $user->id)->where('device_hash', $hash)->exists();
        $hadSessions = UserSession::where('user_id', $user->id)->exists();
        $country = self::headerCountry($request);

        $session = UserSession::create(Device::parse($request->userAgent()) + [
            'user_id' => $user->id,
            'session_id' => $request->session()->getId(),
            'device_hash' => $hash,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'country_code' => $country,
            'is_new_device' => $hadSessions && ! $seenDevice,
            'logged_in_at' => now(),
            'last_seen_at' => now(),
        ]);

        LocateSignIn::dispatch($session->id, $alert && $hadSessions);

        return $session;
    }

    public static function failed(string $email, Request $request): void
    {
        LoginFailure::create([
            'email' => Str::limit(strtolower(trim($email)), 185, ''),
            'user_id' => User::where('email', User::normalizeEmail($email))->value('id'),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'country_code' => self::headerCountry($request),
        ]);
    }

    public static function current(Request $request): ?UserSession
    {
        $user = $request->user();
        if (! $user || ! $request->hasSession()) {
            return null;
        }

        return UserSession::where('user_id', $user->id)->where('session_id', $request->session()->getId())->latest('id')->first();
    }

    public static function end(UserSession $s, string $reason, ?User $by = null): void
    {
        if ($s->ended_at === null) {
            $s->update(['ended_at' => now(), 'end_reason' => $reason, 'ended_by' => $by?->id]);
        }
        if ($s->session_id && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('id', $s->session_id)->delete();
        }
        // Forget "remember me" so the device can't silently sign back in.
        if ($reason !== 'logout') {
            $s->user?->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        }
    }

    public static function endAllFor(User $user, ?User $by = null, ?int $exceptId = null): int
    {
        $n = 0;
        UserSession::where('user_id', $user->id)->whereNull('ended_at')->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->get()
            ->each(function (UserSession $s) use ($by, &$n) {
                self::end($s, 'terminated', $by);
                $n++;
            });
        if ($exceptId === null && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return $n;
    }

    private static function headerCountry(Request $request): ?string
    {
        $c = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $c) && ! in_array($c, ['XX', 'T1'], true) ? $c : null;
    }
}
