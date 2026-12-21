<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\MemberProfile;
use App\Services\MembershipService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, MembershipService $service)
    {
        $user = $request->user()->load('profile', 'membership.category', 'membership.periods.category');

        return view('member.dashboard', [
            'user' => $user,
            'membership' => $user->membership,
            'application' => $user->applications()->with('category')->latest()->first(),
            'openInvoices' => $user->invoices()->where('status', 'open')->latest()->get(),
            'receipts' => $user->receipts()->with('invoice')->latest('issued_at')->take(5)->get(),
            'canRenew' => $user->membership && $service->canRenewNow($user->membership),
            'notifications' => $user->unreadNotifications()->take(5)->get(),
            'memberContent' => $user->membership?->isActive() || $user->isStaff() ? collect()
                ->concat(\App\Models\Post::live()->locale()->where('visibility', 'members')->latest('published_at')->take(4)->get()->map(fn ($p) => ['type' => 'News', 'title' => $p->title, 'url' => route('news.show', $p->slug), 'date' => $p->published_at]))
                ->concat(\App\Models\Event::live()->locale()->where('visibility', 'members')->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->take(3)->get()->map(fn ($e) => ['type' => 'Event', 'title' => $e->title, 'url' => route('events.show', $e->slug), 'date' => $e->starts_at]))
                ->concat(\App\Models\Resource::live()->locale()->where('visibility', 'members')->latest('published_at')->take(4)->get()->map(fn ($r) => ['type' => 'Resource', 'title' => $r->title, 'url' => route('resources.show', $r->slug), 'date' => $r->published_at]))
                : null,
        ]);
    }

    private function activeMembershipOr404(Request $request)
    {
        $m = $request->user()->membership;
        abort_unless($m && $m->status === 'active' && $request->user()->profile?->member_no, 404);

        return $m;
    }

    public function card(Request $request)
    {
        $m = $this->activeMembershipOr404($request);

        return view('member.card', ['membership' => $m->load('category'), 'profile' => $request->user()->profile]);
    }

    public function certificate(Request $request)
    {
        $m = $this->activeMembershipOr404($request);

        return view('member.certificate', ['membership' => $m->load('category'), 'profile' => $request->user()->profile]);
    }

    /** Opt-in directory, visible to active members and staff only. */
    public function directory(Request $request)
    {
        $user = $request->user();
        abort_unless($user->membership?->isActive() || $user->isStaff(), 403, 'The directory is available to active members.');
        $q = trim((string) $request->query('q'));
        $profiles = MemberProfile::query()
            ->where('directory_opt_in', true)
            ->whereHas('user.membership', fn ($m) => $m->where('status', 'active'))
            ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('institution', 'like', "%{$q}%")->orWhere('specialty', 'like', "%{$q}%")))
            ->when($request->query('region'), fn ($w, $r) => $w->where('region', $r))
            ->orderBy('last_name')
            ->paginate(24, ['id', 'title', 'first_name', 'middle_name', 'last_name', 'institution', 'specialty', 'region', 'city'])->withQueryString();

        return view('member.directory', ['profiles' => $profiles, 'q' => $q]);
    }

    public function notifications(Request $request)
    {
        return view('member.notifications', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    public function markRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function support(Request $request)
    {
        return view('member.support', ['requests' => ContactMessage::where('user_id', $request->user()->id)->latest()->take(10)->get()]);
    }

    public function sendSupport(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:150'], 'message' => ['required', 'string', 'max:5000']]);
        ContactMessage::create($data + ['user_id' => $request->user()->id, 'kind' => 'support', 'name' => $request->user()->name, 'email' => $request->user()->email]);

        return back()->with('success', 'Your support request has been sent.');
    }
}
