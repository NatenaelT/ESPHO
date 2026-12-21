@props(['title' => null])
@php
    $links = [
        ['Dashboard', 'member.dashboard', 'member.dashboard', 'layout-dashboard'],
        ['Application', 'member.application.edit', 'member.application.*', 'clipboard-list'],
        ['My research', 'member.contributions.index', 'member.contributions.*', 'microscope'],
        ['Invoices & receipts', 'member.invoices.index', 'member.invoices.*', 'receipt'],
        ['Profile', 'member.profile.edit', 'member.profile.*', 'user-round'],
        ['Directory', 'member.directory', 'member.directory', 'users'],
        ['Notifications', 'member.notifications', 'member.notifications*', 'bell'],
        ['Support', 'member.support', 'member.support', 'life-buoy'],
        ['Privacy', 'member.privacy', 'member.privacy', 'shield'],
    ];
    $unread = auth()->user()->unreadNotifications()->count();
@endphp
<x-layouts.public :title="$title" :noindex="true">
    <div class="container-page py-6 lg:py-10">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[230px_minmax(0,1fr)] lg:gap-8">
            <aside class="min-w-0 no-print">
                <nav aria-label="Account" class="-mx-4 overflow-x-auto px-4 lg:sticky lg:top-24 lg:mx-0 lg:px-0">
                    <ul class="flex gap-1 lg:flex-col">
                        @foreach ($links as [$label, $route, $pattern, $ic])
                            @php($active = request()->routeIs($pattern))
                            <li class="flex-none">
                                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif class="flex items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2 text-sm font-semibold {{ $active ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-700 hover:bg-white' }}">
                                    <x-icon :name="$ic" class="h-4 w-4 {{ $active ? '' : 'text-slate-500' }}" />{{ $label }}
                                    @if ($route === 'member.notifications' && $unread)<span class="ml-auto rounded-full bg-rose-500 px-2 text-xs text-white">{{ $unread }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                        @if (config('society.mfa_required') || auth()->user()->hasMfa())<li class="flex-none"><a href="{{ route('mfa.setup') }}" class="flex items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-white"><x-icon name="key-round" class="h-4 w-4 text-slate-500" />Security</a></li>@endif
                        <li class="flex-none">
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-semibold text-slate-700 hover:bg-white"><x-icon name="log-out" class="h-4 w-4 text-slate-500" />Sign out</button></form>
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
