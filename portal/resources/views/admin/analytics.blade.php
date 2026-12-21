<x-layouts.admin title="Site analytics">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-slate-600">Visits to members.espho.org. Counted without cookies and without storing IP addresses. Bots and staff admin pages are not counted.</p>
        <nav class="flex gap-1" aria-label="Period">
            @foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $d => $label)
                <a href="{{ route('admin.analytics', ['days' => $d]) }}" class="btn-sm {{ $days === $d ? 'btn-primary' : 'btn-secondary' }}" @if ($days === $d) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Page views" :value="number_format($totals['views'])" />
        <x-stat label="Visitors" :value="number_format($totals['visitors'])" :hint="number_format($totals['signed_in']).' signed in'" />
        <x-stat label="Visits from social media" :value="number_format($totals['social'])" tone="leaf" />
        <x-stat label="Active members" :value="number_format($members['active'])" :hint="number_format($members['new_accounts']).' new accounts in this period'" tone="slate" />
    </div>

    @php($max = max(1, $series->max('views')))
    <section class="card mt-6 p-5">
        <h2 class="font-semibold text-slate-900">Daily page views</h2>
        <div class="mt-4 flex h-40 items-end gap-px" role="img" aria-label="Bar chart of daily page views">
            @foreach ($series as $p)
                <div class="group relative flex-1 rounded-t bg-brand-500/80 hover:bg-brand-700" style="height: {{ max(2, round($p['views'] / $max * 100)) }}%">
                    <span class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-2 py-1 text-xs text-white group-hover:block">{{ \Illuminate\Support\Carbon::parse($p['day'])->format('j M') }}: {{ $p['views'] }} views, {{ $p['visitors'] }} visitors</span>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-xs text-slate-500"><span>{{ \Illuminate\Support\Carbon::parse($series->first()['day'])->format('j M') }}</span><span>Today</span></div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Top pages</h2>
            <table class="mt-3 w-full text-sm"><tbody class="divide-y divide-slate-100">
                @forelse ($pages as $row)
                    <tr><td class="py-2 pr-3 break-all">{{ $row->path }}</td><td class="py-2 text-right font-semibold tabular-nums">{{ number_format($row->views) }}</td></tr>
                @empty<tr><td class="py-6 text-center text-slate-500">No visits yet.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Where visitors come from</h2>
            <table class="mt-3 w-full text-sm"><tbody class="divide-y divide-slate-100">
                @forelse ($sources as $row)
                    <tr><td class="py-2 pr-3">{{ $row->source }} @if (in_array($row->source, $social, true))<span class="ml-1 rounded-full bg-emerald-100 px-2 text-xs text-emerald-800">social</span>@endif</td><td class="py-2 text-right font-semibold tabular-nums">{{ number_format($row->visits) }}</td></tr>
                @empty<tr><td class="py-6 text-center text-slate-500">No visits yet.</td></tr>@endforelse
            </tbody></table>
            <p class="mt-3 text-xs text-slate-500">Links shared automatically to Telegram and Facebook carry a tag, so those visits are counted even when the app hides where they came from.</p>
        </section>
    </div>
</x-layouts.admin>
