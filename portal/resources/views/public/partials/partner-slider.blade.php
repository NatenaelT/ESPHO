{{-- Partner slider: slides on its own every few seconds, with previous/next buttons and swipe.
     It pauses on hover or keyboard focus and stays still for people who prefer reduced motion. --}}
@php($detailed = $detailed ?? false)
@php($wrap = ($full ?? false) ? 'container-page' : '')
<div class="relative mt-8" x-data="{
        timer: null,
        paused: false,
        step(dir) { const t = this.$refs.track; const card = t.querySelector('li'); const w = card ? card.getBoundingClientRect().width + 16 : 200;
            if (dir > 0 && t.scrollLeft + t.clientWidth >= t.scrollWidth - 4) t.scrollTo({ left: 0, behavior: 'smooth' });
            else if (dir < 0 && t.scrollLeft <= 4) t.scrollTo({ left: t.scrollWidth, behavior: 'smooth' });
            else t.scrollBy({ left: dir * w, behavior: 'smooth' }); },
        start() { if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.timer = setInterval(() => { if (!this.paused && !document.hidden) this.step(1) }, 3200) },
    }" x-init="start()" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
    role="region" aria-roledescription="carousel" aria-label="{{ $label ?? 'Partners' }}">
    <ul x-ref="track" class="{{ $wrap }} flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth pb-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        @foreach ($partners as $p)
            <li class="{{ $detailed ? 'w-72 sm:w-80' : 'w-40 sm:w-48' }} flex-none snap-start" aria-roledescription="slide">
                @php($tag = $p->website ? 'a' : 'div')
                <{{ $tag }} @if($p->website) href="{{ $p->website }}" target="_blank" rel="noopener" @endif class="card flex h-full {{ $detailed ? 'gap-4 p-5' : 'flex-col items-center justify-center gap-3 p-5 text-center' }} transition hover:-translate-y-0.5 hover:shadow-md">
                    <span class="flex {{ $detailed ? 'h-14 w-14 flex-none' : 'h-16 w-full' }} items-center justify-center">@include('public.partials.partner-logo', ['p' => $p])</span>
                    @if ($detailed)
                        <span class="min-w-0"><span class="block font-semibold text-slate-900">{{ $p->name }}</span>
                            @if ($p->description)<span class="mt-1 line-clamp-3 block text-sm text-slate-600">{{ plain_text($p->description) }}</span>@endif
                            @if ($p->website)<span class="link mt-2 inline-block text-sm">Website<span class="sr-only"> (opens in new tab)</span></span>@endif</span>
                    @elseif ($p->logo)
                        <span class="line-clamp-2 text-xs font-medium text-slate-600">{{ $p->name }}</span>
                    @endif
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
    <div class="{{ $wrap }} mt-2 flex justify-center gap-2">
        <button type="button" class="btn-secondary btn-sm h-10 w-10 rounded-full p-0" @click="step(-1)" aria-label="Previous partners"><x-icon name="chevron-left" class="h-5 w-5" /></button>
        <button type="button" class="btn-secondary btn-sm h-10 w-10 rounded-full p-0" @click="paused = !paused" :aria-label="paused ? 'Play slider' : 'Pause slider'" aria-label="Pause slider"><x-icon name="pause" class="h-4 w-4" x-show="!paused" /><x-icon name="play" class="h-4 w-4" x-show="paused" x-cloak /></button>
        <button type="button" class="btn-secondary btn-sm h-10 w-10 rounded-full p-0" @click="step(1)" aria-label="Next partners"><x-icon name="chevron-right" class="h-5 w-5" /></button>
    </div>
</div>
