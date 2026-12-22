{{-- Photo slider with swipe and arrows. --}}
<div class="relative mt-6" x-data="{ step(d) { const t = this.$refs.track; t.scrollBy({ left: d * t.clientWidth * 0.8, behavior: 'smooth' }) } }" role="region" aria-roledescription="carousel" aria-label="Photos">
    <ul x-ref="track" class="flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        @foreach ($items as $g)
            <li class="w-[80%] flex-none snap-start sm:w-[45%] lg:w-[32%]" aria-roledescription="slide">
                <a href="{{ route('gallery') }}" class="group relative block overflow-hidden rounded-2xl">
                    <img src="{{ $g->media->url() }}" alt="{{ $g->caption ?: $g->title }}" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover transition group-hover:scale-105">
                    @if ($g->caption || $g->title)<span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-3 text-sm font-medium text-white">{{ $g->caption ?: $g->title }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
    <button type="button" class="absolute top-1/2 left-2 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow sm:flex" @click="step(-1)" aria-label="Previous photos"><x-icon name="chevron-left" class="h-5 w-5" /></button>
    <button type="button" class="absolute top-1/2 right-2 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow sm:flex" @click="step(1)" aria-label="Next photos"><x-icon name="chevron-right" class="h-5 w-5" /></button>
</div>
