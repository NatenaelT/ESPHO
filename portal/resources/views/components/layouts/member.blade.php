@props(['title' => null])
@php
    $links = [
        ['Dashboard', 'member.dashboard', 'member.dashboard'],
        ['Application', 'member.application.edit', 'member.application.*'],
        ['Invoices & receipts', 'member.invoices.index', 'member.invoices.*'],
        ['Profile', 'member.profile.edit', 'member.profile.*'],
        ['Directory', 'member.directory', 'member.directory'],
        ['Notifications', 'member.notifications', 'member.notifications'],
        ['Support', 'member.support', 'member.support'],
        ['Privacy', 'member.privacy', 'member.privacy'],
    ];
    $unread = auth()->user()->unreadNotifications()->count();
@endphp
<x-layouts.public :title="$title" :noindex="true">
    <div class="container-page py-8 lg:py-10">
        <div class="grid gap-8 lg:grid-cols-[220px_1fr]">
            <aside class="no-print">
                <nav aria-label="Account" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
                    <ul class="flex gap-1 lg:flex-col">
                        @foreach ($links as [$label, $route, $pattern])
                            @php($active = request()->routeIs($pattern))
                            <li class="flex-none">
                                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif class="flex items-center justify-between gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-brand-700 text-white' : 'text-slate-700 hover:bg-white' }}">
                                    {{ $label }}
                                    @if ($route === 'member.notifications' && $unread)<span class="rounded-full bg-leaf-500 px-2 text-xs text-white">{{ $unread }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                        <li class="flex-none"><a href="{{ route('mfa.setup') }}" class="block whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-white">Security</a></li>
                        <li class="flex-none">
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full whitespace-nowrap rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-white">Sign out</button></form>
                        </li>
                    </ul>
                </nav>
            </aside>
            <div class="min-w-0">
                <x-flash />
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.public>
