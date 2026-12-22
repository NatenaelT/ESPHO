<x-layouts.public :title="$title">
    <x-page-header :title="$intro?->title ?? $title" :subtitle="$intro?->excerpt" />
    <div class="container-page py-12">
        @if ($intro)<div class="prose-content max-w-3xl text-lg">{!! render_markdown($intro->body) !!}</div>@endif
        @if ($pages->isNotEmpty())
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pages as $p)
                    <a href="{{ route('page', $p->slug) }}" class="card group p-6 hover:border-brand-300 hover:shadow-md">
                        <h2 class="text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $p->title }}</h2>
                        @if ($p->excerpt)<p class="mt-2 text-sm text-slate-600">{{ $p->excerpt }}</p>@endif
                        <span class="link mt-4 inline-block text-sm">Read more →</span>
                    </a>
                @endforeach
            </div>
        @elseif (! $intro)
            <x-empty title="Content coming soon">This section is being prepared.</x-empty>
        @endif

        @isset($partners)
            <h2 class="mt-16 text-2xl font-bold text-slate-900">Partners</h2>
            @if ($partners->isEmpty())
                <x-empty class="mt-4" title="No partners listed yet">Approved partners will be listed here.</x-empty>
            @else
                @include('public.partials.partner-slider', ['partners' => $partners, 'detailed' => true])
            @endif
        @endisset
    </div>
</x-layouts.public>
