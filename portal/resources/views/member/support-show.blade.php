<x-layouts.member :title="$ticket->subject">
    <a href="{{ route('member.support') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />All requests</a>
    <div class="mt-2 flex flex-wrap items-center gap-3"><h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $ticket->subject }}</h1>{!! status_badge($ticket->status) !!}</div>
    <p class="mt-1 text-sm text-slate-500">{{ $ticket->reference ?? '#'.$ticket->id }} · {{ \App\Models\ContactMessage::TOPICS[$ticket->topic] ?? ucfirst($ticket->kind) }}</p>
    <div class="mt-6">@include('help.thread', ['viewer' => 'requester'])</div>
    <form method="POST" action="{{ route('member.support.reply', $ticket) }}" class="card mt-6 space-y-4 p-5">
        @csrf
        <x-field name="body" type="textarea" label="{{ $ticket->status === 'closed' ? 'Reply to reopen this request' : 'Add a reply' }}" rows="4" />
        <div class="flex flex-wrap gap-2">
            <button class="btn-primary"><x-icon name="send" class="h-4 w-4" />Send reply</button>
            @if ($ticket->status !== 'closed')<button name="close" value="1" class="btn-ghost" formnovalidate>My problem is solved, close it</button>@endif
        </div>
    </form>
</x-layouts.member>
