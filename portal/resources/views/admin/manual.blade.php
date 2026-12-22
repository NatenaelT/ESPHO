<x-layouts.admin title="Staff manual">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Staff manual</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">Step-by-step guides for running the portal and website. What you can open depends on your role. Pages can be edited under <a class="link" href="{{ Gate::allows('content.edit') ? route('admin.help.index') : route('help.index') }}">Help centre</a>.</p>
        </div>
        <div class="flex gap-2"><a href="{{ route('help.index') }}" class="btn-secondary btn-sm"><x-icon name="book-open" class="h-4 w-4" />Member help centre</a><button type="button" onclick="window.print()" class="btn-secondary btn-sm" data-no-loading><x-icon name="printer" class="h-4 w-4" />Print</button></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
        <nav aria-label="Manual contents" class="lg:sticky lg:top-20 lg:self-start">
            <ol class="card space-y-1 p-3 text-sm">
                @forelse ($staff as $a)<li><a href="#{{ $a->slug }}" class="block rounded-lg px-2 py-1.5 text-slate-700 hover:bg-slate-100">{{ $a->title }}</a></li>
                @empty<li class="px-2 py-1.5 text-slate-500">No staff pages yet.</li>@endforelse
            </ol>
        </nav>
        <div class="space-y-6">
            @foreach ($staff as $a)
                <article id="{{ $a->slug }}" class="card scroll-mt-20 p-6">
                    <h2 class="text-lg font-bold text-slate-900">{{ $a->title }}</h2>
                    @if ($a->summary)<p class="mt-1 text-sm text-slate-500">{{ $a->summary }}</p>@endif
                    <div class="prose mt-4 max-w-none">{!! render_markdown($a->body) !!}</div>
                </article>
            @endforeach
            @if ($member->isNotEmpty())
                <section class="card p-6">
                    <h2 class="font-semibold text-slate-900">Guides members see</h2>
                    <p class="mt-1 text-sm text-slate-500">Useful when you answer a support request: send the member the link.</p>
                    <div class="mt-4 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach ($member as $a)<a class="link truncate" href="{{ route('help.show', $a->slug) }}">{{ $a->title }}</a>@endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
