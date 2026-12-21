<x-layouts.public :title="$item->title" :description="\Illuminate\Support\Str::limit((string) $item->abstract, 160)" og-type="article">
    <x-page-header :title="$item->title" :eyebrow="$item->typeLabel()">
        <p class="mt-3 text-brand-100">{{ $item->authors ?: ($item->user->profile?->full_name ?? $item->user->name) }}@if ($item->year) · {{ $item->year }}@endif</p>
    </x-page-header>
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_300px]">
        <article class="min-w-0">
            @if ($item->abstract)
                <h2 class="text-sm font-bold tracking-wide text-slate-500 uppercase">{{ $item->type === 'grant' ? 'Summary' : 'Abstract' }}</h2>
                <div class="mt-2 whitespace-pre-line text-lg leading-relaxed text-slate-700">{{ $item->abstract }}</div>
            @endif
            @if ($item->keywords)
                <ul class="mt-6 flex flex-wrap gap-2">@foreach (array_filter(array_map('trim', explode(',', $item->keywords))) as $kw)<li><a href="{{ route('knowledge.index', ['q' => $kw]) }}" class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200"><x-icon name="tags" class="h-3 w-3" />{{ $kw }}</a></li>@endforeach</ul>
            @endif
            @if ($item->visibility === 'public')<x-share-bar :url="route('knowledge.show', $item->slug)" :title="$item->title" />@endif
        </article>
        <aside class="card h-fit space-y-4 p-6 text-sm">
            <dl class="space-y-3">
                <div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Shared by</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $item->user->profile?->full_name ?? $item->user->name }}</dd>@if ($item->user->profile?->institution)<dd class="text-slate-500">{{ $item->user->profile->institution }}</dd>@endif</div>
                @if ($item->venue)<div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $item->type === 'grant' ? 'Funder' : 'Published in' }}</dt><dd class="mt-0.5 text-slate-900">{{ $item->venue }}</dd></div>@endif
                @if ($item->type === 'grant')
                    @if ($item->grant_status)<div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Status</dt><dd class="mt-0.5">{{ \App\Models\Contribution::GRANT_STATUSES[$item->grant_status] }}</dd></div>@endif
                    @if ($item->grant_role)<div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Role</dt><dd class="mt-0.5">{{ $item->grant_role }}</dd></div>@endif
                    @if ($item->grant_amount)<div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Amount</dt><dd class="mt-0.5">{{ $item->grant_currency }} {{ number_format((float) $item->grant_amount, 0) }}</dd></div>@endif
                @endif
                <div><dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Added</dt><dd class="mt-0.5">{{ local_date($item->published_at) }}</dd></div>
            </dl>
            <div class="space-y-2 border-t border-slate-100 pt-4">
                @if ($item->doiUrl())<a href="{{ $item->doiUrl() }}" class="btn-secondary w-full" target="_blank" rel="noopener"><x-icon name="external-link" class="h-4 w-4" />DOI: {{ preg_replace('#^https://doi.org/#', '', $item->doiUrl()) }}</a>@endif
                @if ($item->url)<a href="{{ $item->url }}" class="btn-secondary w-full" target="_blank" rel="noopener"><x-icon name="globe" class="h-4 w-4" />Open link</a>@endif
                @if ($item->file_key)<a href="{{ route('knowledge.download', $item->slug) }}" class="btn-primary w-full"><x-icon name="download" class="h-4 w-4" />Download ({{ strtoupper(pathinfo($item->file_name, PATHINFO_EXTENSION)) }})</a>@endif
            </div>
        </aside>
    </div>
</x-layouts.public>
