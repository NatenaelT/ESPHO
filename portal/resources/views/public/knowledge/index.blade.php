<x-layouts.public title="Knowledge hub" description="Publications, research, grants and guidelines from ESPHO and its members.">
    <x-page-header title="Knowledge hub" subtitle="Publications, research, grants and guidelines from ESPHO and its members." eyebrow="Research & evidence">
        <form method="GET" class="mt-6 flex max-w-2xl gap-2" role="search">
            <label for="kq" class="sr-only">Search the knowledge hub</label>
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
                <input id="kq" name="q" value="{{ $q }}" type="search" placeholder="Title, author or keyword" class="input pl-10 text-slate-900">
            </div>
            @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            <button class="btn-accent">Search</button>
        </form>
    </x-page-header>

    <div class="container-page py-10">
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2" aria-label="Filter by type">
            <a href="{{ route('knowledge.index', array_filter(['q' => $q])) }}" class="btn-sm {{ $type ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="files" class="h-4 w-4" />Everything</a>
            @foreach (\App\Models\Contribution::TYPES as $key => [$label, $hint, $ic])
                <a href="{{ route('knowledge.index', array_filter(['type' => $key, 'q' => $q])) }}" class="btn-sm {{ $type === $key ? 'btn-primary' : 'btn-secondary' }}"><x-icon :name="$ic" class="h-4 w-4" />{{ $label }}@if ($counts[$key] ?? 0)<span class="rounded-full bg-black/10 px-1.5 text-[10px]">{{ $counts[$key] }}</span>@endif</a>
            @endforeach
            <a href="{{ route('resources.index') }}" class="btn-sm btn-secondary"><x-icon name="library" class="h-4 w-4" />Guidelines & resources</a>
        </nav>

        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_300px]">
            <div>
                @if ($items->isEmpty())
                    <x-empty title="{{ $q || $type ? 'Nothing matches your search' : 'No member contributions published yet' }}">
                        Members can share publications, research and grants from their account.
                    </x-empty>
                @else
                    <ul class="space-y-4">
                        @foreach ($items as $c)
                            <li><a href="{{ route('knowledge.show', $c->slug) }}" class="card flex gap-4 p-5 hover:border-brand-300 hover:shadow-md">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$c->typeIcon()" /></span>
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-2 text-xs"><span class="font-bold tracking-wide text-leaf-700 uppercase">{{ $c->typeLabel() }}</span>
                                        @if ($c->year)<span class="text-slate-500">{{ $c->year }}</span>@endif
                                        @if ($c->visibility === 'members')<span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Members</span>@endif
                                        @if ($c->type === 'grant' && $c->grant_status)<span class="rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-800">{{ \App\Models\Contribution::GRANT_STATUSES[$c->grant_status] ?? '' }}</span>@endif</span>
                                    <span class="mt-1 block text-lg font-bold leading-snug text-slate-900">{{ $c->title }}</span>
                                    <span class="mt-1 block text-sm text-slate-600">{{ $c->authors ?: ($c->user->profile?->full_name ?? $c->user->name) }}@if ($c->venue) · <em>{{ $c->venue }}</em>@endif</span>
                                    @if ($c->abstract)<span class="mt-2 line-clamp-2 block text-sm text-slate-500">{{ $c->abstract }}</span>@endif
                                </span>
                            </a></li>
                        @endforeach
                    </ul>
                    <div class="mt-6">{{ $items->links() }}</div>
                @endif
            </div>
            <aside class="space-y-6">
                <div class="rounded-3xl bg-gradient-to-br from-brand-800 to-brand-700 p-6 text-white">
                    <x-icon name="file-up" class="h-8 w-8 text-leaf-100" />
                    <h2 class="mt-3 text-lg font-bold">Share your work</h2>
                    <p class="mt-1 text-sm text-brand-100">Members can submit a publication, study, grant or presentation in about two minutes. A reviewer checks it before it appears here.</p>
                    <a href="{{ auth()->check() ? route('member.contributions.create') : route('login') }}" class="btn mt-4 w-full bg-white text-brand-800 hover:bg-brand-50">Submit now</a>
                </div>
                @if ($resources->isNotEmpty())
                    <div class="card p-5">
                        <h2 class="flex items-center gap-2 font-bold text-slate-900"><x-icon name="library" class="h-5 w-5 text-brand-700" />From the society</h2>
                        <ul class="mt-3 space-y-3 text-sm">
                            @foreach ($resources as $r)
                                <li><a href="{{ route('resources.show', $r->slug) }}" class="font-medium text-slate-800 hover:text-brand-700">{{ $r->title }}</a>
                                    <span class="block text-xs text-slate-500">{{ \App\Models\Resource::TYPES[$r->type] ?? $r->type }}</span></li>
                            @endforeach
                        </ul>
                        <a href="{{ route('resources.index') }}" class="link mt-4 inline-flex items-center gap-1 text-sm">All resources<x-icon name="arrow-right" class="h-4 w-4" /></a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.public>
