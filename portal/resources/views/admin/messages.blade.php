<x-layouts.admin title="Messages">
    <nav class="mb-4 flex flex-wrap gap-2">
        @foreach (['open' => 'Open', 'closed' => 'Closed'] as $k => $v)<a href="{{ route('admin.messages.index', ['status' => $k] + request()->only('kind')) }}" class="btn-sm {{ request('status', 'open') === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $v }}</a>@endforeach
        <span class="mx-2 border-l border-slate-300"></span>
        @foreach (['' => 'All types', 'contact' => 'Contact', 'support' => 'Member support', 'privacy' => 'Privacy requests'] as $k => $v)<a href="{{ route('admin.messages.index', ['kind' => $k] + request()->only('status')) }}" class="btn-sm {{ request('kind', '') === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $v }}</a>@endforeach
    </nav>
    @forelse ($messages as $m)
        <article class="card mb-4 p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="font-semibold text-slate-900"><a class="hover:text-brand-700" href="{{ route('admin.messages.show', $m) }}">{{ $m->subject }}</a> @if($m->reference)<span class="font-mono text-xs text-slate-400">{{ $m->reference }}</span>@endif</p><p class="text-sm text-slate-500">{{ $m->name }} &lt;<a class="link" href="mailto:{{ $m->email }}">{{ $m->email }}</a>&gt; · {{ ucfirst($m->kind) }} · {{ local_date($m->created_at, 'j M Y H:i') }}</p></div>
                <form method="POST" action="{{ route('admin.messages.update', $m) }}" class="flex items-center gap-2">@csrf
                    <select name="status" class="input min-h-9 py-1 text-sm" aria-label="Status">@foreach (['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'] as $k => $v)<option value="{{ $k }}" @selected($m->status === $k)>{{ $v }}</option>@endforeach</select>
                    <button class="btn-secondary btn-sm">Update</button></form>
            </div>
            <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm text-slate-700">{{ $m->message }}</p>
            <a href="{{ route('admin.messages.show', $m) }}" class="btn-secondary btn-sm mt-3"><x-icon name="reply" class="h-4 w-4" />Open and reply</a>
        </article>
    @empty<x-empty title="No messages" />@endforelse
    {{ $messages->links() }}
</x-layouts.admin>
