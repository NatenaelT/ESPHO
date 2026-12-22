@if ($gallery->isNotEmpty())
    <section class="bg-white py-14">
        <div class="container-page">
            <div class="flex items-end justify-between gap-4">
                <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="images" class="h-6 w-6 text-brand-700" />Moments of hope & progress</h2>
                <a href="{{ route('gallery') }}" class="link inline-flex items-center gap-1 text-sm">Full gallery<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            @if ($v === 'mosaic')
                <ul class="mt-6 grid auto-rows-[9rem] grid-cols-2 gap-3 sm:auto-rows-[11rem] sm:grid-cols-4">
                    @foreach ($gallery as $i => $g)
                        <li class="{{ $i === 0 ? 'col-span-2 row-span-2' : '' }}"><a href="{{ route('gallery') }}" class="group block h-full overflow-hidden rounded-2xl"><img src="{{ $g->media->url() }}" alt="{{ $g->caption ?: $g->title }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition group-hover:scale-105"></a></li>
                    @endforeach
                </ul>
            @elseif ($v === 'slider')
                @include('public.partials.slider', ['items' => $gallery, 'kind' => 'gallery'])
            @else
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($gallery as $g)
                        <li><a href="{{ route('gallery') }}" class="group block overflow-hidden rounded-2xl"><img src="{{ $g->media->url() }}" alt="{{ $g->caption ?: $g->title }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover transition group-hover:scale-105"></a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif
