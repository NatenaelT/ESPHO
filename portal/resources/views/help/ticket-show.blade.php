<x-layouts.public :title="'Request '.$ticket->reference" :noindex="true">
    <div class="container-page max-w-3xl py-10">
        <x-flash />
        <p class="text-sm text-slate-500"><a class="link" href="{{ route('help.index') }}">Help centre</a> / Request {{ $ticket->reference }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-3"><h1 class="text-2xl font-bold text-slate-900">{{ $ticket->subject }}</h1>{!! status_badge($ticket->status) !!}</div>
        <p class="mt-1 text-sm text-slate-500">Keep this page's link private: anyone with it can read this conversation.</p>
        <div class="mt-6">@include('help.thread', ['viewer' => 'requester'])</div>
        <form method="POST" action="{{ route('help.ticket.reply', ['reference' => $ticket->reference, 'token' => request('token')]) }}" class="card mt-6 space-y-4 p-5">
            @csrf
            <x-field name="body" type="textarea" label="Add a reply" rows="4" required />
            <button class="btn-primary"><x-icon name="send" class="h-4 w-4" />Send reply</button>
        </form>
    </div>
</x-layouts.public>
