<x-layouts.admin title="Security">
    @include('admin.security._nav')
    @error('session')<p class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ $message }}</p>@enderror
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat label="People signed in now" :value="$stats['online']" />
        <x-stat label="Sign-ins today" :value="$stats['today']" />
        <x-stat label="Failed attempts (24 h)" :value="$stats['failed']" />
        <x-stat label="New device or place (7 days)" :value="$stats['flagged']" />
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_280px]">
        <section>
            <form method="GET" class="mb-3 flex items-end gap-2"><x-field name="q" label="Find a person" :value="request('q')" placeholder="Name or email" /><button class="btn-secondary">Search</button></form>
            <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Person</th><th>Device</th><th>Area</th><th>Signed in</th><th>Last active</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
                @forelse ($active as $s)
                    <tr>
                        <td><p class="font-medium">{{ $s->user?->name }}</p><p class="text-xs text-slate-500">{{ $s->user?->email }}</p></td>
                        <td><span class="flex items-center gap-2"><x-icon :name="$s->deviceIcon()" class="h-4 w-4 text-slate-500" />{{ $s->deviceLabel() }}</span>
                            @if ($s->is_new_device)<span class="text-xs font-medium text-amber-700">New device</span>@endif</td>
                        <td>{{ $s->locationLabel() }}<p class="font-mono text-xs text-slate-400">{{ $s->ip }}</p>@if ($s->is_new_location)<span class="text-xs font-medium text-amber-700">New place</span>@endif</td>
                        <td class="whitespace-nowrap">{{ local_date($s->logged_in_at, 'j M H:i') }}</td>
                        <td class="whitespace-nowrap">{{ $s->last_seen_at?->diffForHumans() }}</td>
                        <td class="whitespace-nowrap">
                            @if ($current && $current->id === $s->id)<span class="text-xs font-semibold text-brand-700">You, now</span>@else
                                <form method="POST" action="{{ route('admin.security.sessions.destroy', $s) }}" class="inline" data-confirm="Sign {{ $s->user?->name }} out on {{ $s->deviceLabel() }}?">@csrf @method('DELETE')<button class="btn-secondary btn-sm">Sign out</button></form>
                            @endif
                            @if ($s->user)<form method="POST" action="{{ route('admin.security.users.end-all', $s->user) }}" class="inline" data-confirm="Sign {{ $s->user->name }} out everywhere?">@csrf<button class="btn-ghost btn-sm text-rose-700">Everywhere</button></form>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">Nobody is signed in right now.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="mt-4">{{ $active->links() }}</div>
        </section>
        <aside class="card h-fit p-5">
            <h2 class="font-semibold text-slate-900">Sign-ins by country (30 days)</h2>
            @php($max = max(1, $countries->max() ?? 1))
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($countries as $country => $n)
                    <li><div class="flex justify-between"><span>{{ $country }}</span><span class="text-slate-500">{{ $n }}</span></div><div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-600" style="width: {{ round($n / $max * 100) }}%"></div></div></li>
                @empty
                    <li class="text-slate-500">No location data yet.</li>
                @endforelse
            </ul>
            <p class="mt-4 text-xs text-slate-500">Areas come from the IP address and show the nearest city. People get an email when they sign in from a new device or country.</p>
        </aside>
    </div>
</x-layouts.admin>
