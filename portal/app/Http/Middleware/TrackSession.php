<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use App\Services\SessionTracker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the sign-in log current and enforces "sign out this device":
 * a session ended by the person or an administrator is logged out on its next request.
 */
class TrackSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $request->hasSession()) {
            $sid = $request->session()->getId();
            $row = UserSession::where('user_id', $user->id)->where('session_id', $sid)->latest('id')->first();
            if ($row && $row->ended_at) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'You were signed out on this device. Please sign in again.']);
            }
            if (! $row) {
                // Signed in by "remember me", or a session that started before tracking existed.
                SessionTracker::start($user, $request, alert: true);
            } elseif (! $row->last_seen_at || $row->last_seen_at->lt(now()->subMinutes(5))) {
                $row->forceFill(['last_seen_at' => now(), 'ip' => $request->ip()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
