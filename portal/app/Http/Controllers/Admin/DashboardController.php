<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\HelpArticle;
use App\Models\Invoice;
use App\Models\LoginFailure;
use App\Models\ManualPaymentRequest;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Models\Page;
use App\Models\PaymentAttempt;
use App\Models\Post;
use App\Models\Receipt;
use App\Models\UserSession;
use App\Support\DashboardLayout;
use App\Support\StaffTodo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Staff dashboard. Every tile depends on the person's permissions, so a finance
 * officer, a content editor and a membership officer each see their own work.
 * People can hide and reorder tiles (saved on their account).
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tz = config('society.timezone');
        $months = in_array((int) $request->query('months'), [6, 12], true) ? (int) $request->query('months') : 12;
        $data = ['months' => $months, 'todo' => StaffTodo::for($user)];
        $widgets = ['todo' => 'Your to-do list', 'quick' => 'Quick actions'];

        if (Gate::allows('members.view')) {
            $widgets += ['membership' => 'Membership at a glance', 'growth' => 'Memberships started or renewed', 'categories' => 'Members by level', 'regions' => 'Active members by region', 'renewals' => 'Renewals due soon'];
            $data['membershipCounts'] = Membership::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
            $data['byCategory'] = Membership::join('membership_categories', 'membership_categories.id', '=', 'memberships.membership_category_id')
                ->select('membership_categories.name', 'memberships.status', DB::raw('count(*) as total'))
                ->groupBy('membership_categories.name', 'memberships.status')->get()->groupBy('name');
            $data['byRegion'] = Membership::where('memberships.status', 'active')->join('member_profiles', 'member_profiles.user_id', '=', 'memberships.user_id')
                ->select('member_profiles.region', DB::raw('count(*) as total'))->groupBy('member_profiles.region')->orderByDesc('total')->take(8)->get();
            $data['queue'] = Application::whereIn('state', ['submitted', 'in_review'])->count();
            $data['upcomingRenewals'] = Membership::with('user.profile')->where('status', 'active')
                ->whereBetween('ends_on', [now($tz)->toDateString(), now($tz)->addDays(30)->toDateString()])->orderBy('ends_on')->take(8)->get();
            $data['growth'] = $this->monthly(MembershipPeriod::where('starts_on', '>=', now($tz)->subMonths($months - 1)->startOfMonth()->toDateString())->pluck('starts_on'), $months, fn ($rows) => $rows->count());
        }
        if (Gate::allows('finance.view')) {
            $widgets += ['finance' => 'Finance at a glance', 'revenue' => 'Money collected'];
            $data['openInvoices'] = Invoice::where('status', 'open')->count();
            $data['openInvoicesTotal'] = Invoice::where('status', 'open')->sum('total_minor');
            $data['collectedMonth'] = Receipt::where('issued_at', '>=', now($tz)->startOfMonth()->utc())->sum('amount_minor');
            $data['manualPending'] = ManualPaymentRequest::whereIn('status', ['submitted', 'reviewed'])->count();
            $data['exceptions'] = PaymentAttempt::whereIn('state', ['mismatch', 'expired'])->count();
            $receipts = Receipt::where('issued_at', '>=', now($tz)->subMonths($months - 1)->startOfMonth()->utc())->get(['issued_at', 'amount_minor']);
            $data['revenue'] = $this->monthly($receipts->map(fn ($r) => ['at' => $r->issued_at, 'v' => $r->amount_minor]), $months, fn ($rows) => (int) $rows->sum('v'), money: true);
        }
        if (Gate::allows('content.edit')) {
            $widgets['content'] = 'Website content';
            $data['content'] = collect(['pages' => Page::class, 'posts' => Post::class, 'events' => Event::class, 'resources' => \App\Models\Resource::class])
                ->map(fn ($m) => $m::select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'));
            $data['recentContent'] = Post::latest('updated_at')->take(5)->get(['id', 'title', 'status', 'updated_at']);
        }
        if (Gate::allows('analytics.view')) {
            $widgets['traffic'] = 'Website visitors (14 days)';
            $from = now($tz)->subDays(13)->toDateString();
            $visitors = DB::table('analytics_visitors')->where('day', '>=', $from)->groupBy('day')->selectRaw('day, count(*) as n')->pluck('n', 'day');
            $data['traffic'] = collect(range(13, 0))->map(function ($ago) use ($tz, $visitors) {
                $d = now($tz)->subDays($ago);

                return ['label' => $d->format('D j M'), 'short' => $d->format('j'), 'value' => (int) ($visitors[$d->toDateString()] ?? 0)];
            })->all();
        }
        if (Gate::allows('messages.view')) {
            $widgets['support'] = 'Latest messages and support requests';
            $data['tickets'] = ContactMessage::whereIn('status', ['new', 'in_progress'])->latest()->take(5)->get();
        }
        if (Gate::allows('events.registrations')) {
            $widgets['events'] = 'Upcoming events and registrations';
            $data['upcomingEvents'] = Event::where('starts_at', '>=', now())->orderBy('starts_at')->withCount(['registrations' => fn ($q) => $q->where('status', '!=', 'cancelled')])->take(5)->get();
        }
        if (Gate::allows('security.sessions')) {
            $widgets['security'] = 'Security';
            $data['security'] = [
                'online' => UserSession::active()->distinct('user_id')->count('user_id'),
                'failed' => LoginFailure::where('created_at', '>=', now()->subDay())->count(),
            ];
        }

        $layout = DashboardLayout::resolve($user, 'admin', $widgets);

        return view('admin.dashboard', $data + ['layout' => $layout]);
    }

    /** Group dates (or ['at' => date, 'v' => value]) into the last N months. */
    private function monthly($rows, int $months, \Closure $sum, bool $money = false): array
    {
        $tz = config('society.timezone');
        $rows = collect($rows)->map(fn ($r) => is_array($r) ? $r : ['at' => $r, 'v' => 1])
            ->groupBy(fn ($r) => Carbon::parse($r['at'])->timezone($tz)->format('Y-m'));

        return collect(range($months - 1, 0))->map(function ($ago) use ($rows, $sum, $money, $tz) {
            $m = now($tz)->startOfMonth()->subMonths($ago);
            $v = $sum(collect($rows[$m->format('Y-m')] ?? []));

            return ['label' => $m->format('F Y'), 'short' => $m->format('M'), 'value' => $v, 'display' => $money ? money($v) : number_format($v)];
        })->all();
    }

    /** Staff manual: the help-centre pages for staff, in one place. */
    public function manual()
    {
        return view('admin.manual', [
            'staff' => HelpArticle::where('is_published', true)->where(fn ($q) => $q->where('audience', 'staff')->orWhere('category', 'staff'))->orderBy('sort_order')->get(),
            'member' => HelpArticle::where('is_published', true)->where('audience', '!=', 'staff')->where('category', '!=', 'staff')->orderBy('category')->orderBy('sort_order')->get(['title', 'slug', 'category']),
        ]);
    }
}
