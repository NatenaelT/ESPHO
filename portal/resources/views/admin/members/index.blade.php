<x-layouts.admin title="Members">
    @can('members.manage')<div class="mb-3 flex justify-end"><a href="{{ route('admin.members.create') }}" class="btn-primary"><x-icon name="user-plus" class="h-4 w-4" />Add member</a></div>@endcan
    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-[1fr_150px_170px_170px_160px_auto] lg:items-end">
        <x-field name="q" label="Search" :value="request('q')" placeholder="Name, email, member no., institution" />
        <x-select name="status" label="Status" :options="['none' => 'No membership'] + array_combine(\App\Models\Membership::STATUSES, array_map('ucfirst', \App\Models\Membership::STATUSES))" :value="request('status')" placeholder="All" />
        <x-select name="category" label="Category" :options="$categories->pluck('name', 'id')->all()" :value="request('category')" placeholder="All" />
        <x-select name="region" label="Region" :options="array_combine(config('society.regions'), config('society.regions'))" :value="request('region')" placeholder="All" />
        <x-field name="expires_before" type="date" label="Expires before" :value="request('expires_before')" />
        <div class="flex gap-2"><button class="btn-primary">Filter</button>
            @can('members.export')<a href="{{ route('admin.members.export', request()->query()) }}" class="btn-secondary">CSV</a>@endcan</div>
    </form>
    @if ($members->isEmpty())<x-empty title="No members match" />@else
    <div class="card overflow-x-auto"><table class="table">
        <thead><tr><th>Name</th><th>Member no.</th><th>Category</th><th>Status</th><th>Valid until</th><th>Region</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($members as $u)
                <tr><td><p class="font-medium">{{ $u->profile?->full_name ?? $u->name }}</p><p class="text-xs text-slate-500">{{ $u->email }}</p></td>
                    <td class="font-mono text-xs">{{ $u->profile?->member_no ?? '—' }}</td><td>{{ $u->membership?->category?->name ?? '—' }}</td>
                    <td>{!! $u->membership ? status_badge($u->membership->status) : '<span class="text-xs text-slate-400">none</span>' !!}</td>
                    <td>{{ local_date($u->membership?->ends_on) }}</td><td>{{ $u->profile?->region ?? '—' }}</td>
                    <td class="whitespace-nowrap text-right"><a class="btn-secondary btn-sm" href="{{ route('admin.members.show', $u) }}">View</a>@can('members.manage')<a class="btn-ghost btn-sm" href="{{ route('admin.members.edit', $u) }}">Edit</a>@endcan</td></tr>
            @endforeach
        </tbody></table></div>
    <div class="mt-4">{{ $members->links() }}</div>@endif
</x-layouts.admin>
