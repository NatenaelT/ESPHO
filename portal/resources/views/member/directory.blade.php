<x-layouts.member title="Members' directory">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Members' directory</h1>
    <p class="mt-1 text-sm text-slate-500">Only members who opted in are listed. Visible to active members only. Please do not use for unsolicited marketing.</p>
    <form method="GET" class="card mt-6 grid gap-4 p-4 sm:grid-cols-[1fr_220px_auto] sm:items-end" role="search">
        <x-field name="q" label="Search name, institution or specialty" :value="$q" />
        <x-select name="region" label="Region" :options="array_combine(config('society.regions'), config('society.regions'))" :value="request('region')" placeholder="All regions" />
        <button class="btn-primary">Search</button>
    </form>
    @if ($profiles->isEmpty())
        <x-empty class="mt-6" title="No members found" />
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($profiles as $p)
                <li class="card p-5"><p class="font-semibold text-slate-900">{{ $p->full_name }}</p><p class="text-sm text-slate-600">{{ $p->specialty }}</p><p class="mt-2 text-sm text-slate-500">{{ $p->institution }}@if ($p->region) · {{ $p->region }}@endif</p></li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $profiles->links() }}</div>
    @endif
</x-layouts.member>
