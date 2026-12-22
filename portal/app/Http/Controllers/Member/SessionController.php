<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\LoginFailure;
use App\Models\UserSession;
use App\Services\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Devices & sign-ins: the member sees and signs out their own sessions. */
class SessionController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $current = SessionTracker::current($request);

        return view('member.sessions', [
            'current' => $current,
            'active' => UserSession::where('user_id', $u->id)->active()->latest('last_seen_at')->get(),
            'history' => UserSession::where('user_id', $u->id)->latest('logged_in_at')->take(20)->get(),
            'failures' => LoginFailure::where('user_id', $u->id)->where('created_at', '>=', now()->subDays(30))->latest('created_at')->take(10)->get(),
        ]);
    }

    public function destroy(Request $request, UserSession $session)
    {
        abort_unless($session->user_id === $request->user()->id, 404);
        if ($session->id === SessionTracker::current($request)?->id) {
            return back()->withErrors(['session' => 'To sign out this device, use Sign out in the menu.']);
        }
        SessionTracker::end($session, 'terminated', $request->user());

        return back()->with('success', 'That device has been signed out.');
    }

    public function endOthers(Request $request)
    {
        $n = SessionTracker::endAllFor($request->user(), $request->user(), SessionTracker::current($request)?->id);

        return back()->with('success', $n ? "Signed out {$n} other ".Str::plural('device', $n).'.' : 'No other devices were signed in.');
    }
}
