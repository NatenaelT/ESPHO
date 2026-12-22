<?php

namespace App\Support;

use App\Models\Application;
use App\Models\ContactMessage;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\ManualPaymentRequest;
use App\Models\Page;
use App\Models\PaymentAttempt;
use App\Models\Post;
use App\Models\Refund;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** "What needs me today": one list built from the permissions of the signed-in staff member. */
class StaffTodo
{
    /** @return array<int, array{label:string, count:int, url:string, icon:string, tone:string}> */
    public static function for(User $user): array
    {
        $items = [];
        $add = function (string $ability, string $label, \Closure $count, string $url, string $icon, string $tone = 'brand') use (&$items, $user) {
            if (Gate::forUser($user)->allows($ability)) {
                $items[] = ['label' => $label, 'count' => (int) $count(), 'url' => $url, 'icon' => $icon, 'tone' => $tone];
            }
        };

        $add('applications.review', 'Applications to review', fn () => Application::whereIn('state', ['submitted', 'in_review'])->count(), route('admin.applications.index'), 'clipboard-list', 'amber');
        $add('finance.operate', 'Bank transfers to check', fn () => ManualPaymentRequest::where('status', 'submitted')->count(), route('admin.finance.manual'), 'banknote', 'amber');
        $add('finance.approve', 'Payments, waivers and refunds to approve', fn () => ManualPaymentRequest::where('status', 'reviewed')->count() + Refund::where('status', 'requested')->count(), route('admin.finance.manual'), 'badge-check', 'rose');
        $add('finance.view', 'Payment exceptions', fn () => PaymentAttempt::whereIn('state', ['mismatch'])->count(), route('admin.finance.payments', ['state' => 'mismatch']), 'triangle-alert', 'rose');
        $add('content.publish', 'Content waiting to be published', fn () => Page::where('status', 'in_review')->count() + Post::where('status', 'in_review')->count() + Event::where('status', 'in_review')->count() + \App\Models\Resource::where('status', 'in_review')->count(), route('admin.content.index', ['posts', 'status' => 'in_review']), 'newspaper');
        $add('knowledge.review', 'Research submissions to review', fn () => Contribution::where('status', 'submitted')->count(), route('admin.contributions.index'), 'microscope');
        $add('support.manage', 'Open support requests', fn () => ContactMessage::whereIn('status', ['new', 'in_progress'])->count(), route('admin.messages.index'), 'life-buoy', 'amber');
        $add('events.registrations', 'Event registrations this week', fn () => EventRegistration::where('created_at', '>=', now()->subDays(7))->count(), route('admin.registrations.index'), 'calendar-check', 'leaf');
        $add('security.sessions', 'Sign-ins from a new device or place (7 days)', fn () => UserSession::where('logged_in_at', '>=', now()->subDays(7))->where(fn ($w) => $w->where('is_new_device', true)->orWhere('is_new_location', true))->count(), route('admin.security.history', ['flag' => 'new']), 'fingerprint', 'slate');
        $add('system.health', 'Failed background jobs', fn () => DB::table('failed_jobs')->count(), route('admin.health'), 'server-cog', 'rose');

        return $items;
    }
}
