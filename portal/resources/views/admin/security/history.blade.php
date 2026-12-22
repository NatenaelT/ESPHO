<x-layouts.admin title="Sign-in history">
    @include('admin.security._nav')
    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <x-field name="q" :label="$tab === 'failed' ? 'Email or IP' : 'Person'" :value="request('q')" />
        @if ($tab !== 'failed')
            <x-select name="country" label="Country" :options="$countries->mapWithKeys(fn ($c) => [$c => $c])->all()" :value="request('country')" placeholder="Any" />
            <x-select name="flag" label="Show" :options="['new' => 'Only new device or place']" :value="request('flag')" placeholder="Everything" />
        @endif
        <button class="btn-secondary">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        @if ($tab === 'failed')
            <table class="table"><thead><tr><th>When</th><th>Email tried</th><th>Account</th><th>Device</th><th>IP</th></tr></thead><tbody class="divide-y divide-slate-100">
                @forelse ($rows as $f)<tr><td class="whitespace-nowrap">{{ local_date($f->created_at, 'j M Y H:i') }}</td><td>{{ $f->email }}</td><td>{{ $f->user?->name ?? 'No such account' }}</td><td>{{ implode(' on ', array_filter([\App\Support\Device::parse($f->user_agent)['browser'], \App\Support\Device::parse($f->user_agent)['platform']])) }}</td><td class="font-mono text-xs">{{ $f->ip }} {{ $f->country_code }}</td></tr>
                @empty<tr><td colspan="5" class="p-6 text-center text-slate-500">No failed attempts.</td></tr>@endforelse
            </tbody></table>
        @else
            <table class="table"><thead><tr><th>When</th><th>Person</th><th>Device</th><th>Area</th><th>Ended</th></tr></thead><tbody class="divide-y divide-slate-100">
                @forelse ($rows as $s)
                    <tr><td class="whitespace-nowrap">{{ local_date($s->logged_in_at, 'j M Y H:i') }}</td><td><p class="font-medium">{{ $s->user?->name }}</p><p class="text-xs text-slate-500">{{ $s->user?->email }}</p></td>
                        <td>{{ $s->deviceLabel() }} @if($s->is_new_device)<span class="block text-xs font-medium text-amber-700">New device</span>@endif</td>
                        <td>{{ $s->locationLabel() }} @if($s->is_new_location)<span class="block text-xs font-medium text-amber-700">New place</span>@endif<span class="block font-mono text-xs text-slate-400">{{ $s->ip }}</span></td>
                        <td class="whitespace-nowrap text-sm">{{ $s->ended_at ? local_date($s->ended_at, 'j M H:i').' · '.($s->end_reason === 'terminated' ? 'ended by '.($s->endedBy?->name ?? 'staff') : $s->end_reason) : ($s->isActive() ? 'Active' : 'Expired') }}</td></tr>
                @empty<tr><td colspan="5" class="p-6 text-center text-slate-500">No sign-ins recorded yet.</td></tr>@endforelse
            </tbody></table>
        @endif
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
</x-layouts.admin>
