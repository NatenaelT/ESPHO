<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginFailure;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Who is signed in, from which device and area, sign-in history, and ending sessions. */
class SecurityController extends Controller
{
    private function userFilter(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return fn ($w) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
    }

    public function index(Request $request)
    {
        $active = UserSession::with('user')->active()
            ->when(trim((string) $request->query('q')), $this->userFilter($request))
            ->latest('last_seen_at')->paginate(30)->withQueryString();

        return view('admin.security.index', [
            'active' => $active,
            'stats' => [
                'online' => UserSession::active()->distinct('user_id')->count('user_id'),
                'today' => UserSession::where('logged_in_at', '>=', now()->startOfDay())->count(),
                'failed' => LoginFailure::where('created_at', '>=', now()->subDay())->count(),
                'flagged' => UserSession::where('logged_in_at', '>=', now()->subDays(7))->where(fn ($w) => $w->where('is_new_device', true)->orWhere('is_new_location', true))->count(),
            ],
            'countries' => UserSession::where('logged_in_at', '>=', now()->subDays(30))->whereNotNull('country')->selectRaw('country, count(*) as n')->groupBy('country')->orderByDesc('n')->take(8)->pluck('n', 'country'),
            'current' => SessionTracker::current($request),
        ]);
    }

    public function history(Request $request)
    {
        $tab = $request->query('tab', 'signins');
        if ($tab === 'failed') {
            $rows = LoginFailure::with('user')
                ->when(trim((string) $request->query('q')), fn ($w, $q) => $w->where('email', 'like', "%{$q}%")->orWhere('ip', 'like', "%{$q}%"))
                ->latest('created_at')->paginate(50)->withQueryString();
        } else {
            $rows = UserSession::with('user', 'endedBy')
                ->when(trim((string) $request->query('q')), $this->userFilter($request))
                ->when($request->query('flag') === 'new', fn ($w) => $w->where(fn ($s) => $s->where('is_new_device', true)->orWhere('is_new_location', true)))
                ->when($request->query('country'), fn ($w, $c) => $w->where('country', $c))
                ->latest('logged_in_at')->paginate(50)->withQueryString();
        }

        return view('admin.security.history', ['rows' => $rows, 'tab' => $tab, 'countries' => UserSession::whereNotNull('country')->distinct()->orderBy('country')->pluck('country')]);
    }

    public function destroy(Request $request, UserSession $session)
    {
        if ($session->id === SessionTracker::current($request)?->id) {
            return back()->withErrors(['session' => 'That is your own current session. Use Sign out instead.']);
        }
        SessionTracker::end($session, 'terminated', $request->user());
        AuditLogger::record('security.session_ended', $session->user, ['device' => $session->deviceLabel(), 'location' => $session->locationLabel()]);
        if ($session->user && $session->user_id !== $request->user()->id) {
            Notifier::send($session->user, 'security_session_ended', ['device' => $session->deviceLabel(), 'location' => $session->locationLabel()]);
        }

        return back()->with('success', 'Session ended. '.($session->user?->name ?? 'The user').' is signed out on '.$session->deviceLabel().'.');
    }

    public function endAll(Request $request, User $user)
    {
        $except = $user->id === $request->user()->id ? SessionTracker::current($request)?->id : null;
        $n = SessionTracker::endAllFor($user, $request->user(), $except);
        AuditLogger::record('security.all_sessions_ended', $user, ['count' => $n]);

        return back()->with('success', "Ended {$n} ".Str::plural('session', $n)." for {$user->name}.");
    }
}
