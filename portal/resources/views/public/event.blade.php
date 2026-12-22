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
                @include('public.partials.partner-slider', ['partners' => $sponsors, 'label' => 'Sponsors'])
            @endif
            @if ($event->acceptsRegistrations())
                @php($u = auth()->user())
                <section id="register" class="card mt-12 scroll-mt-24 p-6 sm:p-8">
                    <h2 class="flex items-center gap-2 text-2xl font-bold text-slate-900"><x-icon name="calendar-check" class="h-6 w-6 text-brand-700" />Register for this event</h2>
                    <p class="mt-1 text-sm text-slate-600">It takes under a minute. @if ($event->isFull())<strong class="text-amber-700">The event is full: new registrations go on the waiting list.</strong>@endif @if ($event->registration_closes_at)Registration closes {{ local_date($event->registration_closes_at, 'j M Y, H:i') }}.@endif</p>
                    <x-flash />
                    <form method="POST" action="{{ route('events.register', $event->slug) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <x-field name="name" label="Full name" :value="$u?->profile?->full_name ?? $u?->name" required autocomplete="name" />
                        <x-field name="email" type="email" label="Email" :value="$u?->email" required autocomplete="email" />
                        <x-field name="phone" type="tel" label="Phone (optional)" :value="$u?->profile?->phone" autocomplete="tel" />
                        <x-field name="organization" label="Hospital or organization (optional)" :value="$u?->profile?->institution" />
                        <x-field name="profession" label="Profession (optional)" :value="$u?->profile?->profession" />
                        <div class="sm:col-span-2"><x-field name="notes" type="textarea" rows="2" label="Anything we should know? (optional)" help="For example dietary or accessibility needs." /></div>
                        <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                        <div class="sm:col-span-2"><button class="btn-accent"><x-icon name="calendar-check" class="h-4 w-4" />{{ $event->isFull() ? 'Join the waiting list' : 'Register' }}</button></div>
                    </form>
                </section>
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
            @elseif ($event->acceptsRegistrations())
                <a href="#register" class="btn-accent w-full"><x-icon name="calendar-check" class="h-4 w-4" />Register now</a>
                @if ($event->capacity)<p class="text-center text-xs text-slate-500">{{ max(0, $event->capacity - $event->placesTaken()) }} of {{ $event->capacity }} places left</p>@endif
            @elseif ($event->registration_mode === 'external' && $event->registration_url)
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
