<section class="container-page py-14">
    <div class="grid gap-10 lg:grid-cols-[2fr_1fr]">
        <div>
            <div class="flex items-end justify-between gap-4">
                <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="newspaper" class="h-6 w-6 text-brand-700" />Latest news</h2>
                <a href="{{ route('news.index') }}" class="link inline-flex items-center gap-1 text-sm">All news<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            @if ($posts->isEmpty())
                <x-empty class="mt-6" title="News is on its way">Follow us on social media for the latest updates.</x-empty>
            @else
                <div class="mt-6">@include('public.partials.post-list', ['posts' => $posts, 'layout' => $v])</div>
            @endif
        </div>
        <div>
            <div class="flex items-end justify-between gap-4">
                <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="calendar-days" class="h-6 w-6 text-brand-700" />Events</h2>
                <a href="{{ route('events.index') }}" class="link inline-flex items-center gap-1 text-sm">Calendar<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            @if ($featured)
                <a href="{{ route('events.show', $featured->slug) }}" class="card group mt-6 block overflow-hidden">
                    @if ($featured->cover && $v !== 'list')<img src="{{ $featured->cover->url() }}" alt="" loading="lazy" decoding="async" class="aspect-[16/9] w-full object-cover">@endif
                    <div class="p-5">
                        <p class="text-xs font-bold tracking-wide uppercase {{ $featured->isPast() ? 'text-slate-500' : 'text-leaf-700' }}">{{ $featured->isPast() ? 'Recent event' : 'Coming up' }}</p>
                        <h3 class="mt-1 text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $featured->title }}</h3>
                        <p class="mt-2 flex items-center gap-2 text-sm text-slate-600"><x-icon name="calendar" class="h-4 w-4" />{{ local_date($featured->starts_at, 'j M Y') }}@if($featured->ends_at && ! $featured->ends_at->isSameDay($featured->starts_at)) – {{ local_date($featured->ends_at, 'j M Y') }}@endif</p>
                        @if ($featured->location)<p class="mt-1 flex items-center gap-2 text-sm text-slate-600"><x-icon name="map-pin" class="h-4 w-4" />{{ $featured->location }}</p>@endif
                        @if ($featured->acceptsRegistrations())<span class="btn-accent btn-sm mt-3"><x-icon name="calendar-check" class="h-4 w-4" />Register</span>@endif
                    </div>
                </a>
                <div class="mt-4 space-y-3">
                    @foreach ($events->where('id', '!=', $featured->id) as $event)@include('public.partials.event-row', ['event' => $event])@endforeach
                </div>
            @else
                <x-empty class="mt-6" title="No events scheduled">New events will appear here.</x-empty>
            @endif
        </div>
    </div>
</section>
