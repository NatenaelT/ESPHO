<x-layouts.admin :title="$u->name">
    <a href="{{ route('admin.users.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />Users &amp; roles</a>
    @if ($errors->has('confirm') || $errors->has('delete') || $errors->has('roles'))<p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $errors->first('confirm') ?: ($errors->first('delete') ?: $errors->first('roles')) }}</p>@endif
    <div class="mt-3 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-xl font-bold text-slate-900">{{ $u->name }}</h2><p class="text-sm text-slate-500">{{ $u->email }}</p></div>{!! status_badge($u->account_state) !!}</div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Joined</dt><dd>{{ local_date($u->created_at) }}</dd></div>
                    <div><dt class="text-slate-500">Last sign-in</dt><dd>{{ $u->last_login_at ? local_date($u->last_login_at, 'j M Y H:i') : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Membership</dt><dd>{{ $u->membership?->category?->name ?? '—' }} {!! $u->membership ? status_badge($u->membership->status) : '' !!}</dd></div>
                </dl>
                @if ($u->profile && Gate::allows('members.view'))<a class="link mt-3 inline-block text-sm" href="{{ route('admin.members.show', $u) }}">Open member record</a>@endif
            </section>
            <form method="POST" action="{{ route('admin.users.roles', $u) }}" class="card space-y-4 p-6">
                @csrf @method('PUT')
                <h2 class="font-semibold text-slate-900">Roles and account</h2>
                <fieldset class="grid gap-2 text-sm sm:grid-cols-2"><legend class="sr-only">Roles</legend>
                    @foreach ($roles as $r)<label class="flex items-center gap-2 rounded-lg border border-slate-200 p-2.5"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked($u->roles->contains($r)) class="h-4 w-4"><span><span class="font-medium">{{ $r->name }}</span>@if($r->description)<span class="block text-xs text-slate-500">{{ $r->description }}</span>@endif</span></label>@endforeach
                </fieldset>
                <x-select name="account_state" label="Account" :options="['active' => 'Active', 'suspended' => 'Suspended', 'closed' => 'Closed']" :value="$u->account_state" />
                <button class="btn-primary">Save access</button>
            </form>
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-semibold text-slate-900">Sign-ins and devices</h2>
                    @can('security.sessions')<form method="POST" action="{{ route('admin.security.users.end-all', $u) }}" data-confirm="Sign {{ $u->name }} out everywhere?">@csrf<button class="btn-secondary btn-sm"><x-icon name="log-out" class="h-4 w-4" />Sign out everywhere</button></form>@endcan</div>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($sessions as $s)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2"><span class="flex items-center gap-2"><x-icon :name="$s->deviceIcon()" class="h-4 w-4 text-slate-500" />{{ $s->deviceLabel() }} · {{ $s->locationLabel() }}</span>
                            <span class="text-slate-500">{{ local_date($s->logged_in_at, 'j M Y H:i') }} · {{ $s->isActive() ? 'active' : ($s->end_reason ?? 'expired') }}</span></li>
                    @empty<li class="py-2 text-slate-500">No sign-ins recorded yet.</li>@endforelse
                </ul>
            </section>
        </div>
        <aside class="space-y-6">
            <section class="card p-5 text-sm"><h2 class="font-semibold text-slate-900">Recent actions by this user</h2>
                <ul class="mt-2 space-y-1 text-slate-600">@forelse ($activity as $a)<li>{{ local_date($a->created_at, 'j M H:i') }} · {{ $a->action }}</li>@empty<li>Nothing recorded.</li>@endforelse</ul></section>
            @if ($u->id !== auth()->id())
                <section x-data="{ open: false }" class="card p-5 text-sm">
                    <button type="button" class="btn-ghost w-full text-rose-700" @click="open = !open" data-no-loading><x-icon name="trash-2" class="h-4 w-4" />Delete account</button>
                    <form x-show="open" x-cloak method="POST" action="{{ route('admin.users.destroy', $u) }}" class="mt-3 space-y-3">@csrf @method('DELETE')
                        <p class="text-slate-600">People with invoices keep a closed, anonymised account so the accounts stay complete. Everyone else is removed completely.</p>
                        <label class="block">Type <strong>DELETE</strong> to confirm<input name="confirm" class="input mt-1" autocomplete="off" required></label>
                        <button class="btn-danger btn-sm w-full">Delete account</button></form>
                </section>
            @endif
        </aside>
    </div>
</x-layouts.admin>
