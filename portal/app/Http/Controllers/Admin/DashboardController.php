<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ContactMessage;
use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\Membership;
use App\Models\PaymentAttempt;
use App\Models\Post;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = [];
        $tz = config('society.timezone');

        if (Gate::allows('members.view')) {
            $data['membershipCounts'] = Membership::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
            $data['byCategory'] = Membership::join('membership_categories', 'membership_categories.id', '=', 'memberships.membership_category_id')
                ->select('membership_categories.name', 'memberships.status', DB::raw('count(*) as total'))
                ->groupBy('membership_categories.name', 'memberships.status')->get()->groupBy('name');
            $data['byRegion'] = Membership::where('memberships.status', 'active')->join('member_profiles', 'member_profiles.user_id', '=', 'memberships.user_id')
                ->select('member_profiles.region', DB::raw('count(*) as total'))->groupBy('member_profiles.region')->orderByDesc('total')->take(8)->get();
            $data['queue'] = Application::whereIn('state', ['submitted', 'in_review'])->count();
            $data['upcomingRenewals'] = Membership::with('user.profile')->where('status', 'active')
                ->whereBetween('ends_on', [now($tz)->toDateString(), now($tz)->addDays(30)->toDateString()])->orderBy('ends_on')->take(8)->get();
        }
        if (Gate::allows('finance.view')) {
            $data['openInvoices'] = Invoice::where('status', 'open')->count();
            $data['openInvoicesTotal'] = Invoice::where('status', 'open')->sum('total_minor');
            $data['collectedMonth'] = Receipt::where('issued_at', '>=', now($tz)->startOfMonth()->utc())->sum('amount_minor');
            $data['manualPending'] = ManualPaymentRequest::whereIn('status', ['submitted', 'reviewed'])->count();
            $data['exceptions'] = PaymentAttempt::whereIn('state', ['mismatch', 'expired'])->count();
        }
        if (Gate::allows('content.edit')) {
            $data['inReview'] = Post::where('status', 'in_review')->count();
        }
        if (Gate::allows('messages.view')) {
            $data['newMessages'] = ContactMessage::where('status', 'new')->count();
        }

        return view('admin.dashboard', $data);
    }
}
