<x-layouts.admin :title="$ticket->subject">
    <a href="{{ route('admin.messages.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />All messages</a>
    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_320px]">
        <div>
            <div class="flex flex-wrap items-center gap-3">{!! status_badge($ticket->status) !!}<span class="text-sm text-slate-500">{{ $ticket->reference ?? '#'.$ticket->id }} · {{ ucfirst($ticket->kind) }} · {{ \App\Models\ContactMessage::TOPICS[$ticket->topic] ?? '' }}</span></div>
            <div class="mt-4">@include('help.thread', ['viewer' => 'staff'])</div>
            <form method="POST" action="{{ route('admin.messages.reply', $ticket) }}" class="card mt-6 space-y-4 p-5" x-data="{ internal: false }">
                @csrf
                <div class="flex gap-2 text-sm font-semibold">
                    <button type="button" data-no-loading class="rounded-lg px-3 py-1.5" :class="!internal ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-600'" @click="internal = false">Reply to {{ $ticket->name }}</button>
                    <button type="button" data-no-loading class="rounded-lg px-3 py-1.5" :class="internal ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600'" @click="internal = true">Internal note</button>
                    <input type="hidden" name="internal" :value="internal ? 1 : 0">
                </div>
                <x-field name="body" type="textarea" label="Message" rows="5" required />
                <p class="text-xs text-slate-500" x-show="!internal">The reply is emailed to {{ $ticket->email }}{{ $ticket->user_id ? ' and shown in their account' : ' with a private link to answer' }}.</p>
                <p class="text-xs text-amber-700" x-show="internal" x-cloak>Only staff can see internal notes.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <x-select name="status" label="Then set status" :options="['in_progress' => 'In progress', 'closed' => 'Closed', 'new' => 'New']" :value="$ticket->status === 'new' ? 'in_progress' : $ticket->status" />
                    <button class="btn-primary"><x-icon name="send" class="h-4 w-4" />Send</button>
                </div>
            </form>
        </div>
        <aside class="space-y-4">
            <section class="card space-y-3 p-5 text-sm">
                <p><span class="text-slate-500">From</span><br><strong>{{ $ticket->name }}</strong><br><a class="link" href="mailto:{{ $ticket->email }}">{{ $ticket->email }}</a></p>
                @if ($ticket->user_id && Gate::allows('members.view'))<p><a class="link" href="{{ route('admin.members.show', $ticket->user_id) }}">Open member record</a></p>@endif
                <p><span class="text-slate-500">Received</span><br>{{ local_date($ticket->created_at, 'j M Y H:i') }}</p>
                <p><span class="text-slate-500">Handled by</span><br>{{ $ticket->handler?->name ?? 'Nobody yet' }}</p>
                <form method="POST" action="{{ route('admin.messages.update', $ticket) }}" class="flex items-end gap-2">@csrf
                    <x-select name="status" label="Status" :options="['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed']" :value="$ticket->status" /><button class="btn-secondary btn-sm">Update</button></form>
            </section>
            @if ($others->isNotEmpty())
                <section class="card p-5 text-sm"><p class="font-semibold text-slate-900">Earlier from this person</p><ul class="mt-2 space-y-1">@foreach ($others as $o)<li><a class="link" href="{{ route('admin.messages.show', $o) }}">{{ $o->subject }}</a> <span class="text-xs text-slate-400">{{ local_date($o->created_at) }}</span></li>@endforeach</ul></section>
            @endif
            <form method="POST" action="{{ route('admin.messages.destroy', $ticket) }}" data-confirm="Delete this message and its replies permanently?">@csrf @method('DELETE')<button class="btn-ghost w-full text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete message</button></form>
        </aside>
    </div>
</x-layouts.admin>
