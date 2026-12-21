<x-layouts.admin title="Applications">
    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[200px_220px_1fr_auto] sm:items-end">
        <x-select name="state" label="Status" :options="['queue' => 'Review queue'] + array_combine(\App\Models\Application::STATES, array_map(fn($s) => ucfirst(str_replace('_', ' ', $s)), \App\Models\Application::STATES))" :value="$state" />
        <x-select name="category" label="Category" :options="$categories->pluck('name', 'id')->all()" :value="request('category')" placeholder="All" />
        <x-field name="q" label="Search name or email" :value="request('q')" />
        <button class="btn-primary">Filter</button>
    </form>
    @if ($applications->isEmpty())
        <x-empty title="No applications">Nothing matches these filters.</x-empty>
    @else
        <div class="card overflow-x-auto"><table class="table">
            <thead><tr><th>Applicant</th><th>Category</th><th>Status</th><th>Submitted</th><th>Reviewer</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($applications as $a)
                    <tr>
                        <td><p class="font-medium">{{ $a->user->profile?->full_name ?? $a->user->name }}</p><p class="text-xs text-slate-500">{{ $a->user->email }}</p></td>
                        <td>{{ $a->category->name }}</td><td>{!! status_badge($a->state) !!}</td>
                        <td>{{ $a->submitted_on ? local_date($a->submitted_on, 'j M Y') : '—' }}</td>
                        <td>{{ $a->reviewer?->name ?? '—' }}</td>
                        <td class="text-right"><a class="btn-secondary btn-sm" href="{{ route('admin.applications.show', $a) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody></table></div>
        <div class="mt-4">{{ $applications->links() }}</div>
    @endif
</x-layouts.admin>
