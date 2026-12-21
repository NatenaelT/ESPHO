<x-layouts.public title="Events">
    <x-page-header title="Events" subtitle="Conferences, workshops and webinars." />
    <div class="container-page py-10">
        <nav aria-label="Event timeframe" class="flex gap-2">
            <a href="{{ route('events.index') }}" class="btn-sm {{ ! $past ? 'btn-primary' : 'btn-secondary' }}">Upcoming</a>
            <a href="{{ route('events.index', ['when' => 'past']) }}" class="btn-sm {{ $past ? 'btn-primary' : 'btn-secondary' }}">Past events archive</a>
        </nav>
        @if ($events->isEmpty())
            <x-empty class="mt-8" :title="$past ? 'No past events' : 'No upcoming events'">New events will be announced here.</x-empty>
        @else
            @foreach ($events->groupBy(fn ($e) => local_date($e->starts_at, 'F Y')) as $month => $group)
                <h2 class="mt-10 text-sm font-semibold tracking-wide text-slate-500 uppercase">{{ $month }}</h2>
                <div class="mt-3 grid gap-4 md:grid-cols-2">@foreach ($group as $event)@include('public.partials.event-row', ['event' => $event])@endforeach</div>
            @endforeach
            <div class="mt-8">{{ $events->links() }}</div>
        @endif
    </div>
</x-layouts.public>
