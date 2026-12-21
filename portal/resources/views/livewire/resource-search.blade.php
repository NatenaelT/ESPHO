<div>
    <form wire:submit.prevent class="card grid gap-4 p-4 sm:grid-cols-[1fr_200px_180px_auto] sm:items-end" role="search">
        <div>
            <label for="rs-q" class="label">Search</label>
            <input id="rs-q" type="search" wire:model.live.debounce.350ms="search" class="input" placeholder="Title, author, keyword…" autocomplete="off">
        </div>
        <div>
            <label for="rs-type" class="label">Type</label>
            <select id="rs-type" wire:model.live="type" class="input"><option value="">All types</option>@foreach ($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
        </div>
        <div>
            <label for="rs-access" class="label">Access</label>
            <select id="rs-access" wire:model.live="access" class="input"><option value="">All</option><option value="public">Public</option><option value="members">Members only</option></select>
        </div>
        <button type="button" wire:click="clear" class="btn-secondary" data-no-loading>Clear</button>
    </form>

    <div class="mt-4 flex items-center justify-between text-sm text-slate-500" aria-live="polite">
        <span>{{ $resources->total() }} {{ Str::plural('result', $resources->total()) }}</span>
        <span wire:loading class="text-brand-700">Searching…</span>
    </div>

    @if ($resources->isEmpty())
        <x-empty class="mt-6" title="No resources found">Try different keywords or clear the filters.</x-empty>
    @else
        <ul class="mt-4 grid gap-4 md:grid-cols-2" wire:loading.class="opacity-60">
            @foreach ($resources as $r)
                <li wire:key="r-{{ $r->id }}">
                    <a href="{{ route('resources.show', $r->slug) }}" class="card flex h-full flex-col p-5 hover:border-brand-300 hover:shadow-md">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold tracking-wide text-leaf-700 uppercase">{{ $types[$r->type] ?? $r->type }}</span>
                            @if ($r->visibility === 'members')<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Members only</span>@endif
                        </div>
                        <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $r->title }}</h2>
                        @if ($r->summary)<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $r->summary }}</p>@endif
                        <p class="mt-auto pt-3 text-xs text-slate-500">{{ collect([$r->authors, $r->year])->filter()->join(' · ') }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $resources->links() }}</div>
    @endif
</div>
