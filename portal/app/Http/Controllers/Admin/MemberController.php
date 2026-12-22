<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\AccountDeletion;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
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
            'history' => AuditLog::with('actor')->where(fn ($q) => $q->where('entity_type', 'MemberProfile')->where('entity_id', $user->profile?->id))
                ->orWhere(fn ($q) => $q->where('entity_type', 'Membership')->where('entity_id', $user->membership?->id))->latest('created_at')->take(30)->get(),
        ]);
    }

    public function create()
    {
        return view('admin.members.form', ['member' => new User, 'profile' => new MemberProfile(['directory_opt_in' => false, 'communications_opt_in' => true])]);
    }

    public function edit(User $user)
    {
        return view('admin.members.form', ['member' => $user, 'profile' => $user->profile ?? new MemberProfile]);
    }

    private function rules(?User $user = null): array
    {
        return [
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'title' => ['nullable', 'string', 'max:20'],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'region' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'institution' => ['nullable', 'string', 'max:190'],
            'profession' => ['nullable', 'string', 'max:120'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'license_number' => ['nullable', 'string', 'max:60'],
            'directory_opt_in' => ['boolean'],
            'communications_opt_in' => ['boolean'],
        ];
    }

    public function store(Request $request)
    {
        $request->merge(['email' => User::normalizeEmail((string) $request->input('email')), 'directory_opt_in' => $request->boolean('directory_opt_in'), 'communications_opt_in' => $request->boolean('communications_opt_in')]);
        $data = $request->validate($this->rules() + ['send_invite' => ['nullable', 'boolean']]);
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => trim($data['first_name'].' '.$data['last_name']), 'email' => $data['email'], 'password' => Str::random(40)]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->profile()->create(collect($data)->only(array_keys($this->rules()))->except('email')->all() + ['consent_at' => null]);

            return $user;
        });
        AuditLogger::record('member.created_by_staff', $user, ['email' => $user->email]);
        if ($request->boolean('send_invite')) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return redirect()->route('admin.members.show', $user)->with('success', 'Member added.'.($request->boolean('send_invite') ? ' We emailed '.$user->email.' a link to set a password.' : ''));
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['email' => User::normalizeEmail((string) $request->input('email')), 'directory_opt_in' => $request->boolean('directory_opt_in'), 'communications_opt_in' => $request->boolean('communications_opt_in')]);
        $data = $request->validate($this->rules($user));
        $profile = $user->profile ?? $user->profile()->make();
        $profile->fill(collect($data)->except('email')->all());
        $diff = AuditLogger::diff($profile);
        $profile->user_id = $user->id;
        $profile->save();
        $emailChanged = $user->email !== $data['email'];
        $user->update(['name' => trim($data['first_name'].' '.$data['last_name']), 'email' => $data['email']]);
        AuditLogger::record('member.updated_by_staff', $user, $diff + ($emailChanged ? ['email' => '[changed]'] : []));

        return redirect()->route('admin.members.show', $user)->with('success', 'Member details saved.');
    }

    /**
     * Delete a member. Accounts with invoices or receipts are kept for the financial
     * records but closed and stripped of personal details; others are removed entirely.
     */
    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot delete your own account here.');
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            return back()->withErrors(['delete' => 'Only a super administrator can delete a super administrator.']);
        }
        $request->validate(['confirm' => ['required', 'in:DELETE']], ['confirm.in' => 'Type DELETE in capitals to confirm.']);
        $msg = AccountDeletion::delete($user, $request->user());

        return redirect()->route('admin.members.index')->with('success', $msg);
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
        AuditLogger::record('membership.level_changed', $membership, ['category' => ['from' => $from, 'to' => $to], 'reason' => $data['level_reason']]);

        return back()->with('success', 'Membership level changed to '.$to.'. It applies from the next renewal.');
    }
}
