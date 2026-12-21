@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null, 'ogType' => 'website'])
@php($nav = \App\Support\Navigation::public())
<x-layouts.base :title="$title" :description="$description" :noindex="$noindex" :image="$image" :og-type="$ogType" :analytics="true" class="pb-16 lg:pb-0">
    <header x-data="{ open: false, sub: null }" @keydown.escape.window="open = false; sub = null" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur no-print">
        <div class="container-page flex h-16 items-center justify-between gap-3 lg:h-[72px]">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5" aria-label="{{ config('society.name') }} home">
                <img src="{{ asset('images/logo-160.jpg') }}" alt="" width="48" height="47" class="h-10 w-auto flex-none lg:h-11">
                <span class="flex min-w-0 flex-col leading-tight">
                    <span class="text-lg font-extrabold tracking-tight text-brand-800">{{ config('society.short_name') }}</span>
                    <span class="hidden max-w-[15rem] truncate text-[11px] text-slate-500 sm:block lg:hidden 2xl:block">{{ config('society.name') }}</span>
                </span>
            </a>

            <nav aria-label="Main" class="hidden lg:block">
                <ul class="flex items-center gap-0.5">
                    @foreach ($nav as $i => $item)
                        <li class="relative" @if(isset($item['children'])) @mouseenter="sub = {{ $i }}" @mouseleave="sub = null" @endif>
                            @isset($item['children'])
                                <button type="button" @click="sub = sub === {{ $i }} ? null : {{ $i }}" :aria-expanded="(sub === {{ $i }}).toString()" data-no-loading
                                    class="flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2 py-2 text-sm font-semibold xl:px-2.5 {{ $item['active'] ? 'text-brand-800 bg-brand-50' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <x-icon :name="$item['icon']" class="hidden h-4 w-4 opacity-80 xl:block" />{{ $item['label'] }}<x-icon name="chevron-down" class="h-3.5 w-3.5 opacity-60" />
                                </button>
                                <div x-show="sub === {{ $i }}" x-cloak x-transition.opacity.duration.100ms class="absolute left-0 top-full w-80 pt-2">
                                    <ul class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10">
                                        @foreach ($item['children'] as $c)
                                            <li><a href="{{ $c['url'] }}" @if($c['active']) aria-current="page" @endif class="flex items-start gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50 {{ $c['active'] ? 'bg-brand-50' : '' }}">
                                                <span class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icon :name="$c['icon']" class="h-4 w-4" /></span>
                                                <span><span class="block text-sm font-semibold text-slate-900">{{ $c['label'] }}</span><span class="block text-xs text-slate-500">{{ $c['hint'] }}</span></span>
                                            </a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif class="flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2 py-2 text-sm font-semibold xl:px-2.5 {{ $item['active'] ? 'text-brand-800 bg-brand-50' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <x-icon :name="$item['icon']" class="hidden h-4 w-4 opacity-80 xl:block" />{{ $item['label'] }}</a>
                            @endisset
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex flex-none items-center gap-2">
                @auth
                    @can('admin.access')<a href="{{ route('admin.dashboard') }}" class="btn-ghost btn-sm hidden sm:inline-flex"><x-icon name="layout-dashboard" class="h-4 w-4" />Admin</a>@endcan
                    <a href="{{ route('member.notifications') }}" class="btn-ghost btn-sm relative px-2" aria-label="Notifications">
                        <x-icon name="bell" class="h-5 w-5" />
                        @php($unreadCount = auth()->user()->unreadNotifications()->count())
                        @if ($unreadCount)<span class="absolute right-1 top-1 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span>@endif
                    </a>
                    <a href="{{ route('member.dashboard') }}" class="btn-primary btn-sm hidden sm:inline-flex"><x-icon name="user-round" class="h-4 w-4" />My account</a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost btn-sm hidden sm:inline-flex"><x-icon name="log-in" class="h-4 w-4" />Sign in</a>
                    <a href="{{ route('register') }}" class="btn-accent btn-sm"><x-icon name="user-plus" class="h-4 w-4" />Join</a>
                @endauth
                <button type="button" class="btn-secondary btn-sm px-2 lg:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav" data-no-loading>
                    <span class="sr-only">Menu</span>
                    <span x-show="!open"><x-icon name="menu" /></span><span x-show="open" x-cloak><x-icon name="x" /></span>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" x-show="open" x-cloak x-transition.opacity class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-slate-200 bg-white lg:hidden" aria-label="Mobile">
            <ul class="container-page space-y-1 py-3">
                @foreach ($nav as $i => $item)
                    <li x-data="{ o: {{ $item['active'] ? 'true' : 'false' }} }">
                        @isset($item['children'])
                            <button type="button" @click="o = !o" :aria-expanded="o.toString()" data-no-loading class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-base font-semibold {{ $item['active'] ? 'text-brand-800' : 'text-slate-800' }}">
                                <x-icon :name="$item['icon']" class="h-5 w-5 text-brand-700" />{{ $item['label'] }}
                                <span class="ml-auto transition" :class="o && 'rotate-180'"><x-icon name="chevron-down" class="h-4 w-4" /></span>
                            </button>
                            <ul x-show="o" x-cloak class="mb-2 ml-5 space-y-0.5 border-l border-slate-200 pl-3">
                                @foreach ($item['children'] as $c)
                                    <li><a href="{{ $c['url'] }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[15px] {{ $c['active'] ? 'bg-brand-50 font-semibold text-brand-800' : 'text-slate-700' }}"><x-icon :name="$c['icon']" class="h-4 w-4 text-slate-500" />{{ $c['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @else
                            <a href="{{ $item['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-base font-semibold {{ $item['active'] ? 'bg-brand-50 text-brand-800' : 'text-slate-800' }}"><x-icon :name="$item['icon']" class="h-5 w-5 text-brand-700" />{{ $item['label'] }}</a>
                        @endisset
                    </li>
                @endforeach
                <li class="flex gap-2 border-t border-slate-100 pt-3">
                    @auth
                        <a href="{{ route('member.dashboard') }}" class="btn-primary flex-1"><x-icon name="user-round" class="h-4 w-4" />My account</a>
                        @can('admin.access')<a href="{{ route('admin.dashboard') }}" class="btn-secondary flex-1"><x-icon name="layout-dashboard" class="h-4 w-4" />Admin</a>@endcan
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary flex-1"><x-icon name="log-in" class="h-4 w-4" />Sign in</a>
                        <a href="{{ route('register') }}" class="btn-accent flex-1"><x-icon name="user-plus" class="h-4 w-4" />Join ESPHO</a>
                    @endauth
                </li>
            </ul>
        </nav>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 bg-brand-950 text-brand-100 no-print">
        <div class="container-page grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-160.jpg') }}" alt="" width="44" height="43" class="h-11 w-auto rounded bg-white p-0.5" loading="lazy">
                    <p class="font-bold text-white">{{ config('society.name') }}</p>
                </div>
                <p class="mt-4 max-w-md text-sm text-brand-200">Improving survival and quality of life for children with cancer through specialized treatment, research advancement and sustained advocacy.</p>
                <x-social-links class="mt-5 text-brand-100" />
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Quick links</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ([['Become a member', 'user-plus', route('membership')], ['Knowledge hub', 'book-open', route('knowledge.index')], ['Events', 'calendar-days', route('events.index')], ['Leadership', 'users-round', route('leadership')], ['Gallery', 'images', route('gallery')]] as [$l, $ic, $u])
                        <li><a class="inline-flex items-center gap-2 hover:text-white" href="{{ $u }}"><x-icon :name="$ic" class="h-4 w-4 opacity-70" />{{ $l }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Contact</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @if ($e = society_contact('email'))<li><a class="inline-flex items-center gap-2 hover:text-white" href="mailto:{{ $e }}"><x-icon name="mail" class="h-4 w-4 opacity-70" />{{ $e }}</a></li>@endif
                    @if ($p = society_contact('phone'))<li><a class="inline-flex items-center gap-2 hover:text-white" href="tel:{{ preg_replace('/[^+\d]/', '', $p) }}"><x-icon name="phone" class="h-4 w-4 opacity-70" />{{ $p }}</a></li>@endif
                    @if ($a = society_contact('address'))<li class="flex gap-2"><x-icon name="map-pin" class="mt-0.5 h-4 w-4 flex-none opacity-70" />{{ $a }}</li>@endif
                </ul>
                <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1 text-xs text-brand-300">
                    <li><a class="hover:text-white" href="{{ route('page', 'privacy') }}">Privacy</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'terms') }}">Terms</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'refund-policy') }}">Payments & refunds</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'accessibility') }}">Accessibility</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-brand-900">
            <div class="container-page flex flex-col gap-3 py-5 text-xs text-brand-300 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ config('society.short_name') }}. All rights reserved.</p>
                <div class="flex items-center gap-3">
                    <button type="button" data-install-app hidden class="inline-flex items-center gap-1.5 rounded-full border border-brand-700 px-3 py-1 text-brand-100 hover:text-white" data-no-loading><x-icon name="smartphone" class="h-3.5 w-3.5" />Install the app</button>
                    @foreach (config('society.locales') as $code => $name)
                        <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'text-white font-semibold' : 'hover:text-white' }}" lang="{{ $code }}">{{ $name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </footer>

    {{-- App-style bottom bar on phones --}}
    <nav aria-label="Quick" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden no-print">
        <ul class="grid grid-cols-4">
            @foreach (\App\Support\Navigation::tabs() as [$label, $ic, $url, $active])
                <li><a href="{{ $url }}" @if($active) aria-current="page" @endif class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold {{ $active ? 'text-brand-700' : 'text-slate-500' }}"><x-icon :name="$ic" class="h-5 w-5" />{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
</x-layouts.base>
