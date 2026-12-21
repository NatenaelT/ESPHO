<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
    <nav class="flex gap-2" aria-label="Notifications">
        <a href="{{ route('member.notifications') }}" class="btn-sm {{ request()->routeIs('member.notifications') ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="inbox" class="h-4 w-4" />Inbox</a>
        <a href="{{ route('member.notifications.settings') }}" class="btn-sm {{ request()->routeIs('member.notifications.settings') ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="sliders-horizontal" class="h-4 w-4" />Settings & Telegram</a>
    </nav>
</div>
