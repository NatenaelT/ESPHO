@props(['title' => null])
@php
    $groups = [
        'Overview' => [['Dashboard', 'admin.dashboard', 'admin.dashboard', 'admin.access'], ['Site analytics', 'admin.analytics', 'admin.analytics', 'analytics.view']],
        'Membership' => [
            ['Applications', 'admin.applications.index', 'admin.applications.*', 'applications.review'],
            ['Members', 'admin.members.index', 'admin.members.*', 'members.view'],
            ['Categories & fees', 'admin.categories.index', 'admin.categories.*', 'categories.manage'],
            ['Import register', 'admin.imports.index', 'admin.imports.*', 'members.import'],
        ],
        'Finance' => [
            ['Finance overview', 'admin.finance.dashboard', 'admin.finance.dashboard', 'finance.view'],
            ['Invoices', 'admin.finance.invoices', 'admin.finance.invoices*', 'finance.view'],
            ['Payments', 'admin.finance.payments', 'admin.finance.payments*', 'finance.view'],
            ['Transfers & waivers', 'admin.finance.manual', 'admin.finance.manual*', 'finance.view'],
            ['Refunds', 'admin.finance.refunds', 'admin.finance.refunds*', 'finance.view'],
            ['Settlements', 'admin.finance.settlements', 'admin.finance.settlements*', 'finance.view'],
        ],
        'Content' => [
            ['Pages', ['admin.content.index', 'pages'], 'admin.content.*', 'content.edit', 'pages'],
            ['News', ['admin.content.index', 'posts'], 'admin.content.*', 'content.edit', 'posts'],
            ['Events', ['admin.content.index', 'events'], 'admin.content.*', 'content.edit', 'events'],
            ['Resources', ['admin.content.index', 'resources'], 'admin.content.*', 'content.edit', 'resources'],
            ['Media', 'admin.media.index', 'admin.media.*', 'content.edit'],
            ['Partners', 'admin.partners.index', 'admin.partners.*', 'content.edit'],
        ],
        'Society' => [
            ['Messages', 'admin.messages.index', 'admin.messages.*', 'messages.view'],
            ['Templates', 'admin.templates.index', 'admin.templates.*', 'templates.manage'],
            ['Users & roles', 'admin.users.index', 'admin.users.*', 'roles.manage'],
            ['Roles & permissions', 'admin.roles.index', 'admin.roles.*', 'roles.manage'],
            ['Settings', 'admin.settings', 'admin.settings*', 'settings.manage'],
            ['Audit log', 'admin.audit', 'admin.audit', 'audit.view'],
            ['System health', 'admin.health', 'admin.health', 'system.health'],
        ],
    ];
@endphp
<x-layouts.base :title="($title ? $title.' · ' : '').'Admin'" :noindex="true" class="bg-slate-100">
    <div x-data="{ nav: false }" class="min-h-screen lg:flex">
        <div x-show="nav" x-cloak class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="nav = false"></div>
        <aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full overflow-y-auto bg-brand-950 text-brand-100 transition-transform lg:static lg:translate-x-0 no-print">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-5 py-5">
                <img src="{{ asset('images/logo-160.jpg') }}" alt="" class="h-9 w-auto rounded bg-white p-0.5">
                <span class="font-bold text-white">{{ config('society.short_name') }} Admin</span>
            </a>
            <nav aria-label="Administration" class="px-3 pb-8">
                @foreach ($groups as $group => $items)
                    @php($visible = collect($items)->filter(fn ($i) => Gate::allows($i[3])))
                    @if ($visible->isNotEmpty())
                        <p class="mt-5 px-3 text-xs font-semibold tracking-wider text-brand-400 uppercase">{{ $group }}</p>
                        <ul class="mt-1 space-y-0.5">
                            @foreach ($visible as $i)
                                @php($url = is_array($i[1]) ? route($i[1][0], $i[1][1]) : route($i[1]))
                                @php($active = request()->routeIs($i[2]) && (! isset($i[4]) || request()->route('type') === $i[4]))
                                <li><a href="{{ $url }}" @if($active) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm {{ $active ? 'bg-brand-800 font-semibold text-white' : 'hover:bg-brand-900 hover:text-white' }}">{{ $i[0] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </nav>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 sm:px-6 no-print">
                <button type="button" class="btn-secondary btn-sm lg:hidden" @click="nav = true" data-no-loading><span class="sr-only">Open navigation</span>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
                <p class="truncate text-sm text-slate-500">Signed in as <span class="font-medium text-slate-800">{{ auth()->user()->name }}</span>
                    <span class="hidden sm:inline">· {{ auth()->user()->roles->pluck('name')->join(', ') }}</span></p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('home') }}" class="btn-ghost btn-sm">View site</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-secondary btn-sm">Sign out</button></form>
                </div>
            </header>
            <main id="main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if ($title)<h1 class="mb-6 text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>@endif
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
