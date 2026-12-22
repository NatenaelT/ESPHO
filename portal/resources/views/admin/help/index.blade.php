<x-layouts.admin title="Help centre">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-field name="q" label="Search title" :value="request('q')" />
            <x-select name="category" label="Topic" :options="collect(\App\Models\HelpArticle::CATEGORIES)->map(fn ($c) => $c[0])->all()" :value="request('category')" placeholder="All" />
            <button class="btn-secondary">Filter</button>
        </form>
        <div class="flex gap-2"><a href="{{ route('help.index') }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="external-link" class="h-4 w-4" />View help centre</a><a href="{{ route('admin.help.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />New help page</a></div>
    </div>
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Title</th><th>Topic</th><th>Who sees it</th><th>Views</th><th>Helpful</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse ($articles as $a)
            <tr><td><p class="font-medium">{{ $a->title }}</p><p class="font-mono text-xs text-slate-400">/help/{{ $a->slug }}</p></td><td>{{ $a->categoryLabel() }}</td><td>{{ \App\Models\HelpArticle::AUDIENCES[$a->audience] }}</td><td>{{ $a->views }}</td>
                <td class="whitespace-nowrap text-xs"><span class="text-emerald-700">▲ {{ $a->helpful_yes }}</span> · <span class="text-rose-700">▼ {{ $a->helpful_no }}</span></td>
                <td>{!! status_badge($a->is_published ? 'published' : 'draft') !!}</td>
                <td class="whitespace-nowrap"><a class="btn-ghost btn-sm" href="{{ route('help.show', $a->slug) }}" target="_blank" rel="noopener">View</a><a class="btn-secondary btn-sm" href="{{ route('admin.help.edit', $a) }}">Edit</a></td></tr>
        @empty
            <tr><td colspan="7" class="p-6 text-center text-slate-500">No help pages yet.</td></tr>
        @endforelse
    </tbody></table></div><div class="mt-4">{{ $articles->links() }}</div>
</x-layouts.admin>
