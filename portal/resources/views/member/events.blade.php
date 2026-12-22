<x-layouts.member title="My events">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">My events</h1>
    @if ($registrations->isEmpty())
        <x-empty class="mt-6" title="You haven't registered for any events yet"><a class="link" href="{{ route('events.index') }}">Browse events</a></x-empty>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($registrations as $r)
                <li class="card flex flex-wrap items-center gap-4 p-4">
                    <div class="flex w-14 flex-none flex-col items-center rounded-xl bg-brand-50 py-1.5 text-brand-800"><span class="text-xs font-semibold uppercase">{{ local_date($r->event->starts_at, 'M') }}</span><span class="text-xl font-bold leading-none">{{ local_date($r->event->starts_at, 'd') }}</span></div>
                    <div class="min-w-0 flex-1"><a href="{{ route('events.show', $r->event->slug) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $r->event->title }}</a>
                        <p class="text-sm text-slate-500">{{ local_date($r->event->starts_at, 'D j M Y, H:i') }} · Ref. {{ $r->reference }}</p></div>
                    {!! status_badge($r->status) !!}
                    @if (! in_array($r->status, ['cancelled', 'attended']) && ! $r->event->isPast())
                        <form method="POST" action="{{ route('member.events.cancel', $r) }}" data-confirm="Cancel your registration for {{ $r->event->title }}?">@csrf<button class="btn-ghost btn-sm text-rose-700">Cancel</button></form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($upcoming->isNotEmpty())
        <h2 class="mt-10 text-lg font-semibold text-slate-900">Open for registration</h2>
        <div class="mt-3 space-y-3">@foreach ($upcoming as $event)@include('public.partials.event-row', ['event' => $event])@endforeach</div>
    @endif
</x-layouts.member>
