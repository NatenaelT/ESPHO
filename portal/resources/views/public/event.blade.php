<x-layouts.public :title="$event->title" :description="$event->meta_description ?? $event->summary">
    <x-page-header :title="$event->title" :subtitle="$event->summary" :eyebrow="\App\Models\Event::TYPES[$event->type] ?? 'Event'" />
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_320px]">
        <div>
            <div class="prose-content text-lg">{!! render_markdown($event->body) !!}</div>
            @if ($event->visibility === 'public')<x-share-bar :url="route('events.show', $event->slug)" :title="$event->title" />@endif
        </div>
        <aside class="card h-fit space-y-4 p-6">
            <div><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">When</p>
                <p class="mt-1 font-medium text-slate-900">{{ local_date($event->starts_at, 'l j F Y, H:i') }}@if ($event->ends_at) – {{ local_date($event->ends_at, $event->ends_at->isSameDay($event->starts_at) ? 'H:i' : 'j F Y, H:i') }}@endif</p>
                <p class="text-xs text-slate-500">East Africa Time (Addis Ababa)</p></div>
            <div><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Where</p><p class="mt-1 font-medium text-slate-900">{{ $event->is_online ? 'Online' : ($event->location ?? 'To be announced') }}</p></div>
            @if ($event->isPast())
                <p class="rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-600">This event has ended.</p>
            @elseif ($event->registration_url)
                <a href="{{ $event->registration_url }}" class="btn-accent w-full" rel="noopener" target="_blank">Register<span class="sr-only"> (opens in new tab)</span></a>
            @else
                <p class="text-sm text-slate-500">Registration details will be announced.</p>
            @endif
        </aside>
    </div>
</x-layouts.public>
