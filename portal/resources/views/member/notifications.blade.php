<x-layouts.member title="Notifications">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
        <form method="POST" action="{{ route('member.notifications.read') }}">@csrf<button class="btn-secondary btn-sm">Mark all as read</button></form></div>
    @if ($notifications->isEmpty())
        <x-empty class="mt-6" title="No notifications" />
    @else
        <ul class="card mt-6 divide-y divide-slate-100">
            @foreach ($notifications as $n)
                <li class="p-5 {{ $n->read_at ? '' : 'bg-brand-50/50' }}">
                    <div class="flex items-start justify-between gap-4"><p class="font-semibold text-slate-900">{{ $n->data['subject'] ?? 'Notification' }}</p><time class="flex-none text-xs text-slate-500">{{ local_date($n->created_at, 'j M Y H:i') }}</time></div>
                    @if (! empty($n->data['body']))<p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $n->data['body'] }}</p>@endif
                    @if (! empty($n->data['url']))<a href="{{ $n->data['url'] }}" class="link mt-2 inline-block text-sm">Open →</a>@endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.member>
