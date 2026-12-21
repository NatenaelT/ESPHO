<x-layouts.admin title="System health">
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($checks as $name => $c)
            <li class="card flex items-start gap-3 p-5"><span class="mt-1 h-3 w-3 flex-none rounded-full {{ $c['ok'] ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-hidden="true"></span>
                <div><p class="font-semibold text-slate-900">{{ $name }} <span class="sr-only">{{ $c['ok'] ? 'OK' : 'needs attention' }}</span></p><p class="text-sm text-slate-600">{{ $c['detail'] }}</p></div></li>
        @endforeach
    </ul>
    <p class="mt-6 text-sm text-slate-500">External uptime monitors can poll <code>{{ url('/up') }}</code>.</p>
</x-layouts.admin>
