<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MemberProfile;
use App\Models\Post;
use App\Services\MembershipService;
use App\Support\DashboardLayout;
use App\Support\StaffTodo;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, MembershipService $service)
    {
        $user = $request->user()->load('profile', 'membership.category', 'membership.periods.category', 'roles');
        $membership = $user->membership;
        $application = $user->applications()->with('category')->latest()->first();
        $openInvoices = $user->invoices()->where('status', 'open')->latest()->get();
        $canRenew = $membership && $service->canRenewNow($membership);
        $isStaff = $user->isStaff();

        $widgets = ['next' => 'Your next step', 'shortcuts' => 'Shortcuts', 'membership' => 'Membership', 'application' => 'Application',
            'invoices' => 'Invoices due', 'receipts' => 'Recent receipts', 'events' => 'My events', 'research' => 'My research and contributions',
            'corner' => "Members' corner", 'notifications' => 'New messages', 'support' => 'Help and support'];
        if ($isStaff) {
            $widgets = ['staff' => 'Your staff work'] + $widgets;
        }

        return view('member.dashboard', [
            'user' => $user,
            'membership' => $membership,
            'application' => $application,
            'openInvoices' => $openInvoices,
            'receipts' => $user->receipts()->with('invoice')->latest('issued_at')->take(5)->get(),
            'canRenew' => $canRenew,
            'next' => $this->nextStep($user, $membership, $application, $openInvoices, $canRenew),
            'notifications' => $user->unreadNotifications()->take(5)->get(),
            'myEvents' => EventRegistration::with('event')->where('user_id', $user->id)->where('status', '!=', 'cancelled')
                ->whereHas('event', fn ($e) => $e->where('starts_at', '>=', now()->startOfDay()))->latest()->take(4)->get(),
            'research' => $user->contributions()->latest()->take(4)->get(),
            'tickets' => ContactMessage::where('user_id', $user->id)->whereIn('status', ['new', 'in_progress'])->latest()->take(3)->get(),
            'staffTodo' => $isStaff ? StaffTodo::for($user) : [],
            'layout' => DashboardLayout::resolve($user, 'member', $widgets),
            'memberContent' => $membership?->isActive() || $isStaff ? collect()
                ->concat(Post::live()->locale()->where('visibility', 'members')->latest('published_at')->take(4)->get()->map(fn ($p) => ['type' => 'News', 'title' => $p->title, 'url' => route('news.show', $p->slug), 'date' => $p->published_at]))
                ->concat(Event::live()->locale()->where('visibility', 'members')->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->take(3)->get()->map(fn ($e) => ['type' => 'Event', 'title' => $e->title, 'url' => route('events.show', $e->slug), 'date' => $e->starts_at]))
                ->concat(\App\Models\Resource::live()->locale()->where('visibility', 'members')->latest('published_at')->take(4)->get()->map(fn ($r) => ['type' => 'Resource', 'title' => $r->title, 'url' => route('resources.show', $r->slug), 'date' => $r->published_at]))
                : null,
        ]);
    }

    /**
     * The single most useful thing for this person to do now, based on where
     * they are in the membership journey.
     *
     * @return array{tone:string,icon:string,title:string,text:string,action:?string,url:?string,post:bool}
     */
    private function nextStep($user, $membership, $application, $openInvoices, bool $canRenew): array
    {
        $step = fn ($tone, $icon, $title, $text, $action = null, $url = null, $post = false) => compact('tone', 'icon', 'title', 'text', 'action', 'url', 'post');

        if ($openInvoices->isNotEmpty()) {
            $inv = $openInvoices->first();

            return $step('amber', 'credit-card', 'Pay your membership dues', 'Invoice '.$inv->number.' for '.money($inv->total_minor, $inv->currency).' is waiting. Pay online with Chapa (telebirr, CBE Birr, cards) or by bank transfer.', 'Pay now', route('member.invoices.show', $inv));
        }
        if ($membership?->status === 'active') {
            $days = $membership->daysRemaining();
            if ($days !== null && $days <= 30) {
                return $step('amber', 'refresh-cw', 'Renew before '.local_date($membership->ends_on), "Your membership ends in {$days} day(s). Renew now to keep member access.", $canRenew ? 'Renew membership' : null, $canRenew ? route('member.renew') : null, true);
            }
            if (! $user->profile?->institution && ! $user->profile?->organization_name) {
                return $step('brand', 'user-round-pen', 'Complete your profile', 'Add your institution and specialty so colleagues can find you in the member directory.', 'Edit profile', route('member.profile.edit'));
            }

            return $step('leaf', 'badge-check', 'You are an active member', 'Thank you for supporting the society. Share your research or browse member resources.', 'Share research', route('member.contributions.create'));
        }
        if (in_array($membership?->status, ['expired', 'resigned'], true)) {
            return $step('rose', 'refresh-cw', 'Your membership has ended', 'Renew to restore member access, the directory and member-only resources.', $canRenew ? 'Renew membership' : 'Apply again', $canRenew ? route('member.renew') : route('member.application.edit'), $canRenew);
        }
        if (! $application) {
            return $step('brand', 'clipboard-pen', 'Become a member', 'Choose the membership that fits you (professional, associate, student or organisation) and apply in a few minutes.', 'Start application', route('member.application.edit'));
        }

        return match ($application->state) {
            'draft' => $step('brand', 'clipboard-pen', 'Finish your application', 'Your application is saved as a draft. Complete it and press Submit.', 'Continue application', route('member.application.edit')),
            'needs_correction' => $step('amber', 'pencil-line', 'Your application needs a change', $application->decision_reason ?: 'The reviewer asked for a correction.', 'Update and resubmit', route('member.application.edit')),
            'submitted', 'in_review' => $step('brand', 'hourglass', 'Your application is being reviewed', 'We will email you as soon as there is a decision. Nothing else is needed from you for now.'),
            'rejected' => $step('rose', 'circle-x', 'Your application was not approved', $application->decision_reason ?: 'You can apply again under a different membership type.', 'Start a new application', route('member.application.edit')),
            default => $step('leaf', 'circle-check', 'Application approved', 'Your invoice will appear here shortly.'),
        };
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

    public function saveLayout(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'in:member,admin'],
            'order' => ['array', 'max:40'], 'order.*' => ['string', 'max:40'],
            'hidden' => ['array', 'max:40'], 'hidden.*' => ['string', 'max:40'],
        ]);
        abort_if($data['scope'] === 'admin' && ! $request->user()->hasPermission('admin.access'), 403);
        if ($request->boolean('reset')) {
            DashboardLayout::save($request->user(), $data['scope'], [], []);

            return back()->with('success', 'Dashboard reset to the default layout.');
        }
        DashboardLayout::save($request->user(), $data['scope'], $data['order'] ?? [], $data['hidden'] ?? []);

        return back()->with('success', 'Dashboard layout saved.');
    }
}
