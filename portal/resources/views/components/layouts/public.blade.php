@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null, 'ogType' => 'website'])
@php
    $nav = [
        ['About', route('about'), request()->routeIs('about') || request()->is('p/*')],
        ['Membership', route('membership'), request()->routeIs('membership')],
        ['News', route('news.index'), request()->routeIs('news.*')],
        ['Events', route('events.index'), request()->routeIs('events.*')],
        ['Resources', route('resources.index'), request()->routeIs('resources.*')],
        ['Programs', route('programs'), request()->routeIs('programs')],
        ['Contact', route('contact'), request()->routeIs('contact')],
    ];
@endphp
<x-layouts.base :title="$title" :description="$description" :noindex="$noindex" :image="$image" :og-type="$ogType" :analytics="true">
    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur no-print">
        <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="{{ config('society.name') }} home">
                <img src="{{ asset('images/logo-160.jpg') }}" alt="" width="48" height="47" class="h-10 w-auto lg:h-12">
                <span class="hidden flex-col leading-tight sm:flex">
                    <span class="text-lg font-extrabold tracking-tight text-brand-800">{{ config('society.short_name') }}</span>
                    <span class="max-w-[16rem] text-[11px] leading-snug text-slate-500">{{ config('society.name') }}</span>
                </span>
            </a>
            <nav aria-label="Main" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach ($nav as [$label, $url, $active])
                        <li><a href="{{ $url }}" @if($active) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-100' }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div class="flex items-center gap-2">
                @auth
                    @can('admin.access')<a href="{{ route('admin.dashboard') }}" class="btn-ghost btn-sm hidden sm:inline-flex">Admin</a>@endcan
                    <a href="{{ route('member.dashboard') }}" class="btn-primary btn-sm">My account</a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost btn-sm hidden sm:inline-flex">Sign in</a>
                    <a href="{{ route('register') }}" class="btn-accent btn-sm">Join</a>
                @endauth
                <button type="button" class="btn-secondary btn-sm lg:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav" data-no-loading>
                    <span class="sr-only">Menu</span>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path x-show="!open" stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/><path x-show="open" x-cloak stroke-linecap="round" d="M6 6l12 12M6 18L18 6"/></svg>
                </button>
            </div>
        </div>
        <nav id="mobile-nav" x-show="open" x-cloak x-transition class="border-t border-slate-200 bg-white lg:hidden" aria-label="Mobile">
            <ul class="container-page space-y-1 py-3">
                @foreach ($nav as [$label, $url, $active])
                    <li><a href="{{ $url }}" class="block rounded-lg px-3 py-3 text-base font-medium {{ $active ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-100' }}">{{ $label }}</a></li>
                @endforeach
                @guest<li><a href="{{ route('login') }}" class="block rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-slate-100">Sign in</a></li>@endguest
            </ul>
        </nav>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t border-slate-200 bg-brand-950 text-brand-100 no-print">
        <div class="container-page grid gap-10 py-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-160.jpg') }}" alt="" width="44" height="43" class="h-11 w-auto rounded bg-white p-0.5" loading="lazy">
                    <p class="font-bold text-white">{{ config('society.name') }}</p>
                </div>
                <p class="mt-4 max-w-md text-sm text-brand-200">{{ config('society.tagline') }}</p>
                <x-social-links class="mt-5 text-brand-100" />
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Explore</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a class="hover:text-white" href="{{ route('membership') }}">Become a member</a></li>
                    <li><a class="hover:text-white" href="{{ route('resources.index') }}">Resources</a></li>
                    <li><a class="hover:text-white" href="{{ route('events.index') }}">Events</a></li>
                    <li><a class="hover:text-white" href="{{ route('contact') }}">Contact us</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Contact & policies</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @if (config('society.contact.email'))<li><a class="hover:text-white" href="mailto:{{ config('society.contact.email') }}">{{ config('society.contact.email') }}</a></li>@endif
                    @if (config('society.contact.phone'))<li>{{ config('society.contact.phone') }}</li>@endif
                    @if (config('society.contact.address'))<li>{{ config('society.contact.address') }}</li>@endif
                    <li><a class="hover:text-white" href="{{ route('page', 'privacy') }}">Privacy notice</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'terms') }}">Terms of use</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'refund-policy') }}">Payment & refund policy</a></li>
                    <li><a class="hover:text-white" href="{{ route('page', 'accessibility') }}">Accessibility</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-brand-900">
            <div class="container-page flex flex-col gap-3 py-5 text-xs text-brand-300 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ config('society.short_name') }}. All rights reserved.</p>
                <div class="flex gap-3">
                    @foreach (config('society.locales') as $code => $name)
                        <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'text-white font-semibold' : 'hover:text-white' }}" lang="{{ $code }}">{{ $name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </footer>
</x-layouts.base>
