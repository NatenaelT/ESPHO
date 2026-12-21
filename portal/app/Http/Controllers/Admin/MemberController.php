<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    private function query(Request $request): Builder
    {
        $q = trim((string) $request->query('q'));

        return User::query()->with('profile', 'membership.category')
            ->whereHas('profile')
            ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
                ->orWhereHas('profile', fn ($p) => $p->where('member_no', 'like', "%{$q}%")->orWhere('institution', 'like', "%{$q}%"))))
            ->when($request->query('status'), fn ($w, $s) => $s === 'none' ? $w->doesntHave('membership') : $w->whereHas('membership', fn ($m) => $m->where('status', $s)))
            ->when($request->query('category'), fn ($w, $c) => $w->whereHas('membership', fn ($m) => $m->where('membership_category_id', $c)))
            ->when($request->query('region'), fn ($w, $r) => $w->whereHas('profile', fn ($p) => $p->where('region', $r)))
            ->when($request->query('institution'), fn ($w, $i) => $w->whereHas('profile', fn ($p) => $p->where('institution', 'like', "%{$i}%")))
            ->when($request->query('expires_before'), fn ($w, $d) => $w->whereHas('membership', fn ($m) => $m->whereDate('ends_on', '<=', $d)))
            ->orderBy('name');
    }

    public function index(Request $request)
    {
        return view('admin.members.index', [
            'members' => $this->query($request)->paginate(25)->withQueryString(),
            'categories' => MembershipCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->query($request)->get();
        AuditLogger::record('members.exported', null, ['count' => $rows->count(), 'filters' => $request->query()]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Ethiopic text correctly
            fputcsv($out, ['member_no', 'name', 'email', 'phone', 'region', 'city', 'institution', 'profession', 'specialty', 'category', 'status', 'starts_on', 'ends_on']);
            foreach ($rows as $u) {
                $p = $u->profile;
                $m = $u->membership;
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, [
                    $p?->member_no, $p?->full_name, $u->email, $p?->phone, $p?->region, $p?->city, $p?->institution, $p?->profession, $p?->specialty,
                    $m?->category?->name, $m?->status, $m?->starts_on?->toDateString(), $m?->ends_on?->toDateString(),
                ]));
            }
            fclose($out);
        }, 'members-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(User $user)
    {
        $user->load('profile', 'membership.category', 'membership.periods.category', 'membership.periods.invoice', 'applications.category', 'invoices.receipt');

        return view('admin.members.show', [
            'member' => $user,
            'history' => \App\Models\AuditLog::with('actor')->where(fn ($q) => $q->where('entity_type', 'MemberProfile')->where('entity_id', $user->profile?->id))
                ->orWhere(fn ($q) => $q->where('entity_type', 'Membership')->where('entity_id', $user->membership?->id))->latest('created_at')->take(30)->get(),
        ]);
    }

    public function status(Request $request, User $user, MembershipService $service)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'resigned', 'expired'])], 'reason' => ['required', 'string', 'max:500']]);
        $membership = $user->membership;
        abort_unless($membership instanceof Membership, 404);
        if ($data['status'] === 'active' && (! $membership->ends_on || $membership->ends_on->isPast())) {
            return back()->withErrors(['status' => 'A membership can only be re-activated within a paid or waived period.']);
        }
        $service->setStatus($membership, $data['status'], $data['reason']);

        return back()->with('success', 'Membership status updated.');
    }

    /**
     * Move a member to another membership level (category). Takes effect for the
     * next renewal invoice; paid periods and issued invoices keep their snapshot.
     */
    public function level(Request $request, User $user)
    {
        $data = $request->validate(['membership_category_id' => ['required', 'exists:membership_categories,id'], 'level_reason' => ['required', 'string', 'max:500']]);
        $membership = $user->membership;
        abort_unless($membership instanceof Membership, 404);
        $from = $membership->category?->name;
        $membership->update(['membership_category_id' => $data['membership_category_id']]);
        $to = $membership->fresh()->category?->name;
        \App\Services\AuditLogger::record('membership.level_changed', $membership, ['category' => ['from' => $from, 'to' => $to], 'reason' => $data['level_reason']]);

        return back()->with('success', 'Membership level changed to '.$to.'. It applies from the next renewal.');
    }
}
