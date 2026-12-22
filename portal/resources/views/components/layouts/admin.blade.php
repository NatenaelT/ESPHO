@props(['title' => null])
@php
    $groups = [
        'Overview' => ['layout-dashboard', [['Dashboard', 'admin.dashboard', 'admin.dashboard', 'admin.access', null, 'layout-dashboard'], ['Site analytics', 'admin.analytics', 'admin.analytics', 'analytics.view', null, 'chart-column'], ['Staff manual', 'admin.manual', 'admin.manual', 'admin.access', null, 'book-open-check']]],
        'Membership' => ['id-card', [
            ['Applications', 'admin.applications.index', 'admin.applications.*', 'applications.review', null, 'clipboard-list'],
            ['Members', 'admin.members.index', 'admin.members.*', 'members.view', null, 'users'],
            ['Categories & fees', 'admin.categories.index', 'admin.categories.*', 'categories.manage', null, 'tags'],
            ['Import register', 'admin.imports.index', 'admin.imports.*', 'members.import', null, 'file-spreadsheet'],
        ]],
        'Finance' => ['wallet', [
            ['Finance overview', 'admin.finance.dashboard', 'admin.finance.dashboard', 'finance.view', null, 'chart-line'],
            ['Invoices', 'admin.finance.invoices', 'admin.finance.invoices*', 'finance.view', null, 'file-text'],
            ['Payments', 'admin.finance.payments', 'admin.finance.payments*', 'finance.view', null, 'credit-card'],
            ['Transfers & waivers', 'admin.finance.manual', 'admin.finance.manual*', 'finance.view', null, 'banknote'],
            ['Refunds', 'admin.finance.refunds', 'admin.finance.refunds*', 'finance.view', null, 'coins'],
            ['Settlements', 'admin.finance.settlements', 'admin.finance.settlements*', 'finance.view', null, 'landmark'],
        ]],
        'Website' => ['globe', [
            ['Pages', ['admin.content.index', 'pages'], 'admin.content.*', 'content.edit', 'pages', 'file-text'],
            ['News', ['admin.content.index', 'posts'], 'admin.content.*', 'content.edit', 'posts', 'newspaper'],
            ['Events', ['admin.content.index', 'events'], 'admin.content.*', 'content.edit', 'events', 'calendar-days'],
            ['Event registrations', 'admin.registrations.index', 'admin.registrations.*', 'events.registrations', null, 'calendar-check'],
            ['Resources', ['admin.content.index', 'resources'], 'admin.content.*', 'content.edit', 'resources', 'library'],
            ['Leadership & speakers', 'admin.people.index', 'admin.people.*', 'content.edit', null, 'users-round'],
            ['Gallery & Facebook', 'admin.gallery.index', 'admin.gallery.*', 'content.edit', null, 'images'],
            ['Media', 'admin.media.index', 'admin.media.*', 'content.edit', null, 'image'],
            ['Partners', 'admin.partners.index', 'admin.partners.*', 'content.edit', null, 'heart-handshake'],
            ['Appearance & themes', 'admin.appearance', 'admin.appearance*', 'site.design', null, 'palette'],
            ['Menus', 'admin.menus.index', 'admin.menus.*', 'site.design', null, 'list-tree'],
        ]],
        'Knowledge hub' => ['book-open', [
            ['Member submissions', 'admin.contributions.index', 'admin.contributions.*', 'knowledge.review', null, 'microscope'],
        ]],
        'Society' => ['settings', [
            ['Messages & support', 'admin.messages.index', 'admin.messages.*', 'messages.view', null, 'inbox'],
            ['Help centre', 'admin.help.index', 'admin.help.*', 'support.manage', null, 'life-buoy'],
            ['Templates', 'admin.templates.index', 'admin.templates.*', 'templates.manage', null, 'mail'],
            ['Users & roles', 'admin.users.index', 'admin.users.*', 'roles.manage', null, 'user-check'],
            ['Roles & permissions', 'admin.roles.index', 'admin.roles.*', 'roles.manage', null, 'shield-check'],
            ['Settings', 'admin.settings', 'admin.settings*', 'settings.manage', null, 'sliders-horizontal'],
            ['Security & sessions', 'admin.security.index', 'admin.security.*', 'security.sessions', null, 'fingerprint'],
            ['Audit log', 'admin.audit', 'admin.audit', 'audit.view', null, 'scroll-text'],
            ['System health', 'admin.health', 'admin.health', 'system.health', null, 'server-cog'],
        ]],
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
                @foreach ($groups as $group => [$gicon, $items])
                    @php($visible = collect($items)->filter(fn ($i) => Gate::allows($i[3])))
                    @if ($visible->isNotEmpty())
                        @php($groupActive = $visible->contains(fn ($i) => request()->routeIs($i[2]) && (! $i[4] || request()->route('type') === $i[4])))
                        <div x-data="{ o: {{ $groupActive || $group === 'Overview' ? 'true' : 'false' }} }" class="mt-6 first:mt-2">
                            <button type="button" @click="o = !o" :aria-expanded="o.toString()" data-no-loading class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold tracking-wider text-brand-300 uppercase hover:text-white">
                                <x-icon :name="$gicon" class="h-4 w-4" />{{ $group }}<span class="ml-auto transition" :class="o && 'rotate-180'"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                            </button>
                            <ul x-show="o" x-cloak class="mt-1.5 space-y-1">
                                @foreach ($visible as $i)
                                    @php($url = is_array($i[1]) ? route($i[1][0], $i[1][1]) : route($i[1]))
                                    @php($active = request()->routeIs($i[2]) && (! $i[4] || request()->route('type') === $i[4]))
                                    <li><a href="{{ $url }}" @if($active) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ $active ? 'bg-brand-800 font-semibold text-white' : 'hover:bg-brand-900 hover:text-white' }}"><x-icon :name="$i[5]" class="h-4 w-4 opacity-80" />{{ $i[0] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 sm:px-6 no-print">
                <button type="button" class="btn-secondary btn-sm flex-none lg:hidden" @click="nav = true" data-no-loading><span class="sr-only">Open navigation</span>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
                <p class="min-w-0 flex-1 truncate text-sm text-slate-500"><span class="hidden sm:inline">Signed in as </span><span class="font-medium text-slate-800">{{ auth()->user()->name }}</span>
                    <span class="hidden sm:inline">· {{ auth()->user()->roles->pluck('name')->join(', ') }}</span></p>
                <div class="flex flex-none items-center gap-2">
                    <a href="{{ route('admin.manual') }}" class="btn-ghost btn-sm" title="Staff manual"><x-icon name="circle-help" class="h-4 w-4" /><span class="hidden md:inline">Help</span></a>
                    <a href="{{ route('home') }}" class="btn-ghost btn-sm"><x-icon name="globe" class="h-4 w-4" /><span class="hidden sm:inline">View site</span></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-secondary btn-sm"><x-icon name="log-out" class="h-4 w-4" /><span class="hidden sm:inline">Sign out</span></button></form>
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
