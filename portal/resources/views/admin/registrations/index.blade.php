<x-layouts.admin title="Event registrations">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="grid w-full gap-3 sm:grid-cols-2 lg:flex lg:w-auto lg:flex-wrap lg:items-end">
            <x-field name="q" label="Search" :value="request('q')" placeholder="Name, email, reference" />
            <x-select name="event" label="Event" :options="$events" :value="request('event')" placeholder="All events" />
            <x-select name="status" label="Status" :options="\App\Models\EventRegistration::STATUSES" :value="request('status')" placeholder="Any status" />
            <button class="btn-secondary">Filter</button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('admin.registrations.export', request()->query()) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" />Export CSV</a>
            <a href="{{ route('admin.registrations.create', ['event' => request('event')]) }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Add registration</a>
        </div>
    </div>
    @if ($event)
        <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="card p-4"><p class="text-xs text-slate-500">Event</p><p class="truncate font-semibold">{{ $event->title }}</p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">Places</p><p class="text-xl font-bold">{{ $event->placesTaken() }}@if($event->capacity)<span class="text-sm font-normal text-slate-500"> / {{ $event->capacity }}</span>@endif</p></div>
            @foreach (\App\Models\EventRegistration::STATUSES as $k => $v)
                @continue($k === 'registered' && ! isset($counts[$k]))
                <div class="card p-4"><p class="text-xs text-slate-500">{{ $v }}</p><p class="text-xl font-bold">{{ $counts[$k] ?? 0 }}</p></div>
            @endforeach
        </div>
    @endif
    @if ($registrations->isEmpty())
        <x-empty title="No registrations yet">Turn on “Registration: on this site” when editing an event, and its form appears on the event page.</x-empty>
    @else
        <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Name</th><th>Event</th><th>Organization</th><th>Status</th><th>Registered</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
            @foreach ($registrations as $r)
                <tr><td><a href="{{ route('admin.registrations.show', $r) }}" class="font-medium hover:text-brand-700">{{ $r->name }}</a><p class="text-xs text-slate-500">{{ $r->email }} · {{ $r->reference }}</p></td>
                    <td class="max-w-[16rem]"><span class="line-clamp-2">{{ $r->event?->title }}</span></td><td>{{ $r->organization ?: '—' }}</td><td>{!! status_badge($r->status) !!}</td><td class="whitespace-nowrap">{{ local_date($r->created_at, 'j M Y') }}</td>
                    <td class="whitespace-nowrap"><a class="btn-ghost btn-sm" href="{{ route('admin.registrations.show', $r) }}">View</a><a class="btn-secondary btn-sm" href="{{ route('admin.registrations.edit', $r) }}">Edit</a></td></tr>
            @endforeach
        </tbody></table></div>
        <div class="mt-4">{{ $registrations->links() }}</div>
    @endif
</x-layouts.admin>
