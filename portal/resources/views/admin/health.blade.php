<x-layouts.admin title="System health">
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($checks as $name => $c)
            <li class="card flex items-start gap-3 p-5"><span class="mt-1 h-3 w-3 flex-none rounded-full {{ $c['ok'] ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-hidden="true"></span>
                <div><p class="font-semibold text-slate-900">{{ $name }} <span class="sr-only">{{ $c['ok'] ? 'OK' : 'needs attention' }}</span></p><p class="text-sm text-slate-600">{{ $c['detail'] }}</p></div></li>
        @endforeach
    </ul>

    <section class="card mt-6 p-6" aria-labelledby="opt-h">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="opt-h" class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="gauge" class="h-5 w-5 text-brand-700" />Daily optimisation</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Runs automatically every night at 03:30 (Addis Ababa time). It clears expired sessions and cache, trims old logs, shrinks oversized pictures, optimises database tables and rebuilds the speed caches. You don't need to do anything; the button is here if you want to run it now.</p>
            </div>
            <form method="POST" action="{{ route('admin.health.optimize') }}">@csrf<button class="btn-primary btn-sm"><x-icon name="zap" class="h-4 w-4" />Run now</button></form>
        </div>
        @if ($optimize)
            <p class="mt-4 text-sm text-slate-500">Last run {{ local_date($optimize['ran_at'], 'j M Y H:i') }}, took {{ $optimize['seconds'] }} seconds.</p>
            <div class="mt-2 overflow-x-auto"><table class="table"><thead><tr><th>Step</th><th class="text-right">Result</th></tr></thead><tbody class="divide-y divide-slate-100">
                @foreach ($optimize['steps'] as $s)<tr><td>{{ $s['label'] }}</td><td class="text-right {{ $s['ok'] ? '' : 'text-rose-700' }}">{{ $s['result'] }}</td></tr>@endforeach
            </tbody></table></div>
        @else
            <p class="mt-4 text-sm text-slate-500">It has not run yet.</p>
        @endif
    </section>
    <p class="mt-6 text-sm text-slate-500">External uptime monitors can poll <code>{{ url('/up') }}</code>.</p>
</x-layouts.admin>
