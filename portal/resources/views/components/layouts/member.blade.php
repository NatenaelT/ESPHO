@props(['title' => null])
@php
    $links = \App\Support\Navigation::menu('member');
    $unread = auth()->user()->unreadNotifications()->count();
    $notifUrl = route('member.notifications');
@endphp
<x-layouts.public :title="$title" :noindex="true">
    <div class="container-page py-6 lg:py-10">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[230px_minmax(0,1fr)] lg:gap-8">
            <aside class="min-w-0 no-print">
                <nav aria-label="Account" class="-mx-4 overflow-x-auto px-4 lg:sticky lg:top-24 lg:mx-0 lg:px-0">
                    <ul class="flex gap-1 lg:flex-col">
                        @foreach ($links as $l)
                            <li class="flex-none">
                                <a href="{{ $l['url'] }}" @if($l['new_tab']) target="_blank" rel="noopener" @endif @if($l['active']) aria-current="page" @endif class="flex items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2 text-sm font-semibold {{ $l['active'] ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-700 hover:bg-white' }}">
                                    <x-icon :name="$l['icon']" class="h-4 w-4 {{ $l['active'] ? '' : 'text-slate-500' }}" />{{ $l['label'] }}
                                    @if ($l['url'] === $notifUrl && $unread)<span class="ml-auto rounded-full bg-rose-500 px-2 text-xs text-white">{{ $unread }}</span>@endif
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
