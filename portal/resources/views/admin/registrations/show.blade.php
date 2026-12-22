<x-layouts.admin :title="'Registration '.$r->reference">
    <a href="{{ route('admin.registrations.index', ['event' => $r->event_id]) }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />Registrations for this event</a>
    <div class="mt-3 grid gap-6 lg:grid-cols-3">
        <section class="card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">{{ $r->name }}</h2>{!! status_badge($r->status) !!}</div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                @foreach (['Reference' => $r->reference, 'Email' => $r->email, 'Phone' => $r->phone, 'Organization' => $r->organization, 'Profession' => $r->profession, 'Registered' => local_date($r->created_at, 'j M Y H:i'), 'Last change' => local_date($r->updated_at, 'j M Y H:i')] as $k => $v)
                    <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium text-slate-900">{{ $v ?: '—' }}</dd></div>
                @endforeach
                <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="whitespace-pre-line text-slate-900">{{ $r->notes ?: '—' }}</dd></div>
            </dl>
        </section>
        <aside class="space-y-4">
            <section class="card p-5 text-sm"><p class="text-slate-500">Event</p><a class="font-semibold text-slate-900 hover:text-brand-700" href="{{ route('events.show', $r->event->slug) }}" target="_blank" rel="noopener">{{ $r->event->title }}</a><p class="text-slate-500">{{ local_date($r->event->starts_at, 'D j M Y, H:i') }}</p>
                @if ($r->user_id && Gate::allows('members.view'))<p class="mt-3"><a class="link" href="{{ route('admin.members.show', $r->user_id) }}">Registered with a member account</a></p>@endif</section>
            <a href="{{ route('admin.registrations.edit', $r) }}" class="btn-primary w-full"><x-icon name="square-pen" class="h-4 w-4" />Edit registration</a>
            <form method="POST" action="{{ route('admin.registrations.destroy', $r) }}" data-confirm="Delete this registration permanently?">@csrf @method('DELETE')<button class="btn-ghost w-full text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete</button></form>
        </aside>
    </div>
</x-layouts.admin>
