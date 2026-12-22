<x-layouts.member title="Devices & sign-ins">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-2xl font-bold tracking-tight text-slate-900">Devices &amp; sign-ins</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">Every device signed in to your account. If you don't recognise one, sign it out and change your password. Places are approximate (nearest city).</p></div>
        @if ($active->count() > 1)
            <form method="POST" action="{{ route('member.sessions.end-others') }}" data-confirm="Sign out every device except this one?">@csrf<button class="btn-secondary"><x-icon name="log-out" class="h-4 w-4" />Sign out all other devices</button></form>
        @endif
    </div>
    @error('session')<p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ $message }}</p>@enderror

    <h2 class="mt-8 font-semibold text-slate-900">Signed in now</h2>
    <ul class="mt-3 grid gap-3 md:grid-cols-2">
        @forelse ($active as $s)
            @php($isMe = $current && $s->id === $current->id)
            <li class="card flex gap-4 p-4 {{ $isMe ? 'ring-2 ring-brand-200' : '' }}">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl {{ $isMe ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-600' }}"><x-icon :name="$s->deviceIcon()" /></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-900">{{ $s->deviceLabel() }} @if($isMe)<span class="ml-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-800">This device</span>@endif</p>
                    <p class="mt-0.5 flex items-center gap-1 text-sm text-slate-600"><x-icon name="map-pin" class="h-3.5 w-3.5" />{{ $s->locationLabel() }}</p>
                    <p class="text-xs text-slate-500">Signed in {{ local_date($s->logged_in_at, 'j M Y, H:i') }} · active {{ $s->last_seen_at?->diffForHumans() }}</p>
                    @if ($s->is_new_device || $s->is_new_location)<p class="mt-1 text-xs font-medium text-amber-700">{{ $s->is_new_device ? 'New device' : '' }}{{ $s->is_new_device && $s->is_new_location ? ' · ' : '' }}{{ $s->is_new_location ? 'New place' : '' }}</p>@endif
                </div>
                @unless ($isMe)
                    <form method="POST" action="{{ route('member.sessions.destroy', $s) }}" data-confirm="Sign out {{ $s->deviceLabel() }}?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Sign out</button></form>
                @endunless
            </li>
        @empty
            <li class="text-sm text-slate-500">No active sessions recorded yet.</li>
        @endforelse
    </ul>

    <h2 class="mt-10 font-semibold text-slate-900">Recent sign-ins</h2>
    <div class="card mt-3 overflow-x-auto"><table class="table"><thead><tr><th>When</th><th>Device</th><th>Place</th><th>Ended</th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($history as $s)
            <tr><td class="whitespace-nowrap">{{ local_date($s->logged_in_at, 'j M Y, H:i') }}</td><td>{{ $s->deviceLabel() }}</td><td>{{ $s->locationLabel() }}</td>
                <td class="whitespace-nowrap text-slate-500">{{ $s->ended_at ? local_date($s->ended_at, 'j M H:i').' ('.str_replace('terminated', 'signed out remotely', $s->end_reason).')' : ($s->isActive() ? 'Still signed in' : 'Expired') }}</td></tr>
        @endforeach
    </tbody></table></div>

    @if ($failures->isNotEmpty())
        <h2 class="mt-10 font-semibold text-slate-900">Failed sign-in attempts (last 30 days)</h2>
        <ul class="card mt-3 divide-y divide-slate-100 text-sm">@foreach ($failures as $f)<li class="flex justify-between p-3"><span>{{ \App\Support\Device::parse($f->user_agent)['browser'] ?? 'Unknown' }} · IP {{ $f->ip }}</span><span class="text-slate-500">{{ local_date($f->created_at, 'j M Y, H:i') }}</span></li>@endforeach</ul>
        <p class="mt-2 text-xs text-slate-500">A few failed attempts are usually typos. Many you don't recognise? Change your password.</p>
    @endif
</x-layouts.member>
