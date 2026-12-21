<x-layouts.admin :title="$meta['label']">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-field name="q" label="Search title" :value="request('q')" />
            <x-select name="status" label="Status" :options="['draft' => 'Draft', 'in_review' => 'In review', 'published' => 'Published', 'unpublished' => 'Unpublished']" :value="request('status')" placeholder="All" />
            <button class="btn-secondary">Filter</button>
        </form>
        <a href="{{ route('admin.content.create', $meta['type']) }}" class="btn-primary">New {{ $meta['singular'] }}</a>
    </div>
    @if ($items->isEmpty())<x-empty title="Nothing here yet">Create the first {{ $meta['singular'] }}.</x-empty>@else
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Title</th><th>Language</th><th>Visibility</th><th>Status</th><th>Publish date</th><th>Updated</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($items as $i)<tr><td><p class="font-medium">{{ $i->title }}</p><p class="font-mono text-xs text-slate-400">{{ $i->slug }}</p></td><td class="uppercase">{{ $i->locale }}</td><td class="capitalize">{{ $i->visibility }}</td>
            <td>{!! status_badge($i->status) !!} @if ($i->isScheduled())<span class="text-xs text-sky-700">scheduled</span>@endif</td><td>{{ $i->published_at ? local_date($i->published_at, 'j M Y H:i') : '—' }}</td><td>{{ local_date($i->updated_at, 'j M Y') }}</td>
            <td><a class="btn-secondary btn-sm" href="{{ route('admin.content.edit', [$meta['type'], $i->id]) }}">Edit</a></td></tr>@endforeach
    </tbody></table></div><div class="mt-4">{{ $items->links() }}</div>@endif
</x-layouts.admin>
