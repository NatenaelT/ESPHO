<x-layouts.admin :title="$member->profile?->full_name ?? $member->name">
    @php($m = $member->membership)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.members.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />All members</a>
        <div class="flex flex-wrap gap-2">
            @can('members.manage')<a href="{{ route('admin.members.edit', $member) }}" class="btn-secondary btn-sm"><x-icon name="square-pen" class="h-4 w-4" />Edit details</a>@endcan
            @can('security.sessions')<form method="POST" action="{{ route('admin.security.users.end-all', $member) }}" data-confirm="Sign {{ $member->name }} out on every device?">@csrf<button class="btn-secondary btn-sm"><x-icon name="log-out" class="h-4 w-4" />Sign out everywhere</button></form>@endcan
            @can('members.delete')
                <div x-data="{ open: false }" class="relative">
                    <button type="button" class="btn-ghost btn-sm text-rose-700" @click="open = !open" data-no-loading><x-icon name="trash-2" class="h-4 w-4" />Delete</button>
                    <form x-show="open" x-cloak @click.outside="open = false" method="POST" action="{{ route('admin.members.destroy', $member) }}" class="absolute right-0 z-20 mt-2 w-80 space-y-3 rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-xl">
                        @csrf @method('DELETE')
                        <p class="text-slate-700">{{ $member->invoices->isNotEmpty() ? 'This member has invoices, so the account is closed and personal details removed. Financial records are kept.' : 'This permanently deletes the account, profile and applications.' }}</p>
                        <label class="block">Type <strong>DELETE</strong> to confirm<input name="confirm" class="input mt-1" autocomplete="off" required></label>
                        <button class="btn-danger btn-sm w-full">Delete member</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
    @if ($errors->has('confirm') || $errors->has('delete'))<p class="mb-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $errors->first('confirm') ?: $errors->first('delete') }}</p>@endif
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="text-slate-500">Email</dt><dd class="font-medium">{{ $member->email }} @if (! $member->email_verified_at)<span class="text-xs text-amber-700">(unverified)</span>@endif</dd></div>
                    <div><dt class="text-slate-500">Member number</dt><dd class="font-mono">{{ $member->profile?->member_no ?? '—' }}</dd></div>
                    @foreach (['phone' => 'Phone', 'region' => 'Region', 'city' => 'City', 'institution' => 'Institution', 'profession' => 'Profession', 'specialty' => 'Specialty', 'license_number' => 'License no.'] as $k => $l)
                        <div><dt class="text-slate-500">{{ $l }}</dt><dd>{{ $member->profile?->$k ?? '—' }}</dd></div>
                    @endforeach
                    <div><dt class="text-slate-500">Directory</dt><dd>{{ $member->profile?->directory_opt_in ? 'Opted in' : 'Not listed' }}</dd></div>
                    <div><dt class="text-slate-500">Account</dt><dd>{!! status_badge($member->account_state) !!}</dd></div>
                </dl>
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Membership periods</h2>
                @if (! $m || $m->periods->isEmpty())<p class="mt-2 text-sm text-slate-500">No periods recorded.</p>@else
                <div class="mt-3 overflow-x-auto"><table class="table"><thead><tr><th>Start</th><th>End</th><th>Category</th><th>Source</th><th>Invoice</th></tr></thead><tbody class="divide-y divide-slate-100">
                    @foreach ($m->periods as $p)<tr><td>{{ local_date($p->starts_on) }}</td><td>{{ local_date($p->ends_on) }}</td><td>{{ $p->category->name }}</td><td class="capitalize">{{ $p->source }}</td><td class="font-mono text-xs">{{ $p->invoice?->number ?? '—' }}</td></tr>@endforeach
                </tbody></table></div>@endif
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Applications</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">@forelse ($member->applications as $a)<li class="flex justify-between py-2"><span>#{{ $a->id }} · {{ $a->category->name }} · {{ local_date($a->submitted_on) }}</span><span class="flex items-center gap-2">{!! status_badge($a->state) !!}@can('applications.review')<a class="link" href="{{ route('admin.applications.show', $a) }}">Open</a>@endcan</span></li>@empty<li class="py-2 text-slate-500">None</li>@endforelse</ul>
            </section>
            @can('finance.view')
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Invoices</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">@forelse ($member->invoices as $i)<li class="flex justify-between py-2"><a class="link font-mono" href="{{ route('admin.finance.invoices.show', $i) }}">{{ $i->number }}</a><span>{{ money($i->total_minor) }} {!! status_badge($i->status) !!}</span></li>@empty<li class="py-2 text-slate-500">None</li>@endforelse</ul>
            </section>
            @endcan
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Change history</h2>
                <ul class="mt-3 space-y-1 text-sm">@forelse ($history as $h)<li><span class="text-slate-500">{{ local_date($h->created_at, 'j M Y H:i') }}</span> · {{ $h->action }} @if ($h->actor) by {{ $h->actor->name }}@endif @if ($h->changes)<span class="text-xs text-slate-500">({{ implode(', ', array_keys($h->changes)) }})</span>@endif</li>@empty<li class="text-slate-500">No changes recorded.</li>@endforelse</ul>
            </section>
        </div>
        <aside class="space-y-6">
            <div class="card p-6">
                <p class="text-sm text-slate-500">Membership</p>
                @if ($m)
                    <p class="mt-1 text-lg font-semibold">{{ $m->category->name }}</p>
                    <div class="mt-2">{!! status_badge($m->status) !!}</div>
                    <p class="mt-2 text-sm">{{ local_date($m->starts_on) }} – {{ local_date($m->ends_on) }}</p>
                    @if ($m->activation_reason)<p class="mt-2 text-xs text-slate-500">{{ $m->activation_reason }}</p>@endif
                @else<p class="mt-1 text-sm">No membership record.</p>@endif
            </div>
            @if ($m)
                @can('members.manage')
                <form method="POST" action="{{ route('admin.members.status', $member) }}" class="card space-y-4 p-6">
                    @csrf
                    <h2 class="font-semibold text-slate-900">Change status</h2>
                    <x-select name="status" label="New status" :options="['active' => 'Active', 'suspended' => 'Suspended', 'resigned' => 'Resigned', 'expired' => 'Expired']" :value="$m->status" />
                    <x-field name="reason" type="textarea" label="Reason" required rows="3" />
                    <button class="btn-primary w-full">Update status</button>
                </form>
                <form method="POST" action="{{ route('admin.members.level', $member) }}" class="card space-y-4 p-6">
                    @csrf
                    <h2 class="font-semibold text-slate-900">Change membership level</h2>
                    <x-select name="membership_category_id" label="Level" :options="\App\Models\MembershipCategory::orderBy('sort_order')->pluck('name', 'id')->all()" :value="$m->membership_category_id" />
                    <x-field name="level_reason" type="textarea" label="Reason" required rows="2" help="The new level's fee applies from the next renewal." />
                    <button class="btn-secondary w-full">Change level</button>
                </form>
                @endcan
            @endif
        </aside>
    </div>
</x-layouts.admin>
