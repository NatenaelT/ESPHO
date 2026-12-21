<x-layouts.member title="Notifications">
    @include('member.partials.notification-tabs')
    @if ($notifications->isEmpty())
        <x-empty class="mt-6" title="No notifications">Choose what you would like to hear about under Settings.</x-empty>
    @else
        <form method="POST" action="{{ route('member.notifications.read') }}" class="mt-4 text-right">@csrf<button class="btn-ghost btn-sm"><x-icon name="check" class="h-4 w-4" />Mark all as read</button></form>
        <ul class="card mt-2 divide-y divide-slate-100">
            @foreach ($notifications as $n)
                @php($ic = ['news' => 'newspaper', 'events' => 'calendar-days', 'knowledge' => 'book-open'][$n->data['topic'] ?? ''] ?? 'bell')
                <li class="flex gap-4 p-5 {{ $n->read_at ? '' : 'bg-brand-50/50' }}">
                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl {{ $n->read_at ? 'bg-slate-100 text-slate-500' : 'bg-brand-100 text-brand-700' }}"><x-icon :name="$ic" class="h-4 w-4" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-4"><p class="font-semibold text-slate-900">{{ $n->data['subject'] ?? 'Notification' }}</p><time class="flex-none text-xs text-slate-500">{{ local_date($n->created_at, 'j M H:i') }}</time></div>
                        @if (! empty($n->data['body']))<p class="mt-1 line-clamp-3 whitespace-pre-line text-sm text-slate-600">{{ $n->data['body'] }}</p>@endif
                        @if (! empty($n->data['url']))<a href="{{ $n->data['url'] }}" class="link mt-2 inline-flex items-center gap-1 text-sm">Open<x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.member>
