<x-layouts.public :title="$event->title" :description="$event->meta_description ?? $event->summary" :image="$event->cover?->url()">
    <x-page-header :title="$event->title" :subtitle="$event->summary" :eyebrow="\App\Models\Event::TYPES[$event->type] ?? 'Event'" />
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_320px]">
        <div class="min-w-0">
            @if ($event->cover)<img src="{{ $event->cover->url() }}" alt="{{ $event->cover->alt_text }}" class="mb-8 aspect-[16/9] w-full rounded-3xl object-cover" decoding="async">@endif
            <div class="prose-content text-lg">{!! render_markdown($event->body) !!}</div>

            @if ($guests->isNotEmpty())
                <h2 class="mt-12 flex items-center gap-2 text-2xl font-bold text-slate-900"><x-icon name="award" class="h-6 w-6 text-brand-700" />Guest of honour</h2>
                <ul class="mt-5 grid gap-5 sm:grid-cols-2">@foreach ($guests as $person)@include('public.partials.person-card', ['person' => $person])@endforeach</ul>
            @endif
            @if ($speakers->isNotEmpty())
                <h2 class="mt-12 flex items-center gap-2 text-2xl font-bold text-slate-900"><x-icon name="megaphone" class="h-6 w-6 text-brand-700" />Speakers</h2>
                <ul class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-3">@foreach ($speakers as $person)@include('public.partials.person-card', ['person' => $person, 'size' => 'h-20 w-20'])@endforeach</ul>
            @endif
            @if ($sponsors->isNotEmpty())
                <h2 class="mt-12 flex items-center gap-2 text-2xl font-bold text-slate-900"><x-icon name="heart-handshake" class="h-6 w-6 text-brand-700" />Sponsors</h2>
                <ul class="mt-5 grid grid-cols-3 items-center gap-6 sm:grid-cols-4">
                    @foreach ($sponsors as $s)<li class="flex justify-center" title="{{ $s->name }}">@if ($s->logo)<img src="{{ $s->logo->url() }}" alt="{{ $s->name }}" loading="lazy" decoding="async" class="h-14 w-auto max-w-[140px] object-contain">@else<span class="text-sm font-semibold">{{ $s->name }}</span>@endif</li>@endforeach
                </ul>
            @endif
            @if ($event->visibility === 'public')<x-share-bar :url="route('events.show', $event->slug)" :title="$event->title" />@endif
        </div>
        <aside class="card h-fit space-y-5 p-6 lg:sticky lg:top-24">
            <div class="flex gap-3"><x-icon name="calendar-days" class="mt-0.5 h-5 w-5 flex-none text-brand-700" /><div>
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">When</p>
                <p class="mt-1 font-medium text-slate-900">{{ local_date($event->starts_at, 'l j F Y, H:i') }}@if ($event->ends_at) – {{ local_date($event->ends_at, $event->ends_at->isSameDay($event->starts_at) ? 'H:i' : 'j F Y, H:i') }}@endif</p>
                <p class="text-xs text-slate-500">East Africa Time (Addis Ababa)</p></div></div>
            <div class="flex gap-3"><x-icon :name="$event->is_online ? 'monitor-smartphone' : 'map-pin'" class="mt-0.5 h-5 w-5 flex-none text-brand-700" /><div>
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Where</p><p class="mt-1 font-medium text-slate-900">{{ $event->is_online ? 'Online' : ($event->location ?? 'To be announced') }}</p></div></div>
            @if ($event->isPast())
                <p class="flex items-center gap-2 rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-600"><x-icon name="clock" class="h-4 w-4" />This event has ended.</p>
            @elseif ($event->registration_url)
                <a href="{{ $event->registration_url }}" class="btn-accent w-full" rel="noopener" target="_blank"><x-icon name="external-link" class="h-4 w-4" />Register<span class="sr-only"> (opens in new tab)</span></a>
            @else
                <p class="text-sm text-slate-500">Registration details will be announced.</p>
            @endif
            @if ($event->slug === 'espho-inauguration-2026')
                <a href="{{ route('resources.show', 'espho-inauguration-2026-programme') }}" class="btn-secondary w-full"><x-icon name="download" class="h-4 w-4" />Official programme (PDF)</a>
            @endif
        </aside>
    </div>
</x-layouts.public>
