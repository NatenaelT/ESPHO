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

    // Which group holds the current page — used to auto-expand it and keep it highlighted.
    $activeGroup = null;
    foreach ($groups as $g => [$gi, $gitems]) {
        foreach ($gitems as $gi2) {
            if (Gate::allows($gi2[3]) && request()->routeIs($gi2[2]) && (! $gi2[4] || request()->route('type') === $gi2[4])) {
                $activeGroup = $g;
                break 2;
            }
        }
    }
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
@endphp
<x-layouts.base :title="($title ? $title.' · ' : '').'Admin'" :noindex="true" class="bg-slate-100">
    <div
        x-data="adminNav(@js($activeGroup))"
        x-cloak
        @keydown.escape.window="mobile = false"
        class="min-h-screen"
        style="font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans', 'Noto Sans Ethiopic', sans-serif"
    >
        {{-- Mobile overlay --}}
        <div x-show="mobile" x-transition.opacity @click="mobile = false" class="fixed inset-0 z-30 bg-slate-900/50 md:hidden" aria-hidden="true"></div>

        {{-- Sidebar --}}
        <aside
            :class="[ mobile ? 'translate-x-0' : '-translate-x-full md:translate-x-0', collapsed ? 'md:w-[68px]' : 'md:w-[260px]' ]"
            class="fixed inset-y-0 left-0 z-40 flex w-[260px] flex-col bg-brand-950 text-brand-100 shadow-xl transition-[transform,width] duration-200 ease-out md:shadow-none no-print"
            aria-label="Admin navigation"
        >
            {{-- Header (stationary) --}}
            <div class="flex h-16 flex-none items-center gap-2.5 px-3">
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5 rounded-md p-1 hover:bg-white/5" :title="rail ? '{{ config('society.short_name') }} Admin' : null">
                    <img src="{{ asset('images/logo-160.jpg') }}" alt="" class="h-9 w-9 flex-none rounded-md bg-white object-contain p-0.5">
                    <span class="truncate font-semibold tracking-tight text-white" x-show="!rail">{{ config('society.short_name') }} <span class="text-brand-300">Admin</span></span>
                </a>
                <button type="button" @click="toggleCollapsed()" data-no-loading class="ml-auto hidden h-8 w-8 flex-none items-center justify-center rounded-md text-brand-300 hover:bg-white/10 hover:text-white md:inline-flex" :class="collapsed && 'mx-auto ml-0'" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :aria-pressed="collapsed.toString()">
                    <span class="transition-transform duration-200" :class="collapsed && 'rotate-180'"><x-icon name="chevrons-left" class="h-5 w-5" /></span>
                </button>
                <button type="button" @click="mobile = false" data-no-loading class="ml-auto inline-flex h-8 w-8 flex-none items-center justify-center rounded-md text-brand-300 hover:bg-white/10 hover:text-white md:hidden" aria-label="Close navigation">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            {{-- Menu (independently scrollable) --}}
            <nav aria-label="Administration" class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto px-2.5 py-2" :class="collapsed && 'md:overflow-y-auto md:px-2'">
                @foreach ($groups as $group => [$gicon, $items])
                    @php($visible = collect($items)->filter(fn ($i) => Gate::allows($i[3])))
                    @continue($visible->isEmpty())
                    @php($isActiveGroup = $group === $activeGroup)
                    <div class="relative mt-1 first:mt-0">
                        {{-- Parent menu. When the rail is collapsed, a click expands the sidebar and opens the group. --}}
                        <button
                            type="button"
                            @click="rail ? expandInto('{{ $group }}') : toggle('{{ $group }}')"
                            data-no-loading
                            :aria-expanded="isOpen('{{ $group }}').toString()"
                            aria-controls="grp-{{ $loop->index }}"
                            :title="rail ? @js($group) : null"
                            @class(['flex w-full items-center gap-3 rounded-md px-2.5 py-2 text-left transition-colors hover:bg-white/5', 'bg-white/5' => $isActiveGroup])
                            :class="collapsed ? 'md:justify-center md:px-0' : ''"
                        >
                            <span @class(['flex h-7 w-7 flex-none items-center justify-center rounded-md', 'text-white' => $isActiveGroup, 'text-brand-300' => ! $isActiveGroup])><x-icon :name="$gicon" class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1 truncate text-[13px] font-semibold tracking-wide {{ $isActiveGroup ? 'text-white' : 'text-brand-200' }}" x-show="!rail">{{ $group }}</span>
                            <span class="flex-none text-brand-400 transition-transform duration-200" x-show="!rail" :class="isOpen('{{ $group }}') && 'rotate-90'"><x-icon name="chevron-right" class="h-4 w-4" /></span>
                        </button>

                        {{-- Submenu, inline (expanded sidebar) --}}
                        <div id="grp-{{ $loop->index }}" x-show="!rail" class="grid transition-[grid-template-rows] duration-200 ease-out" :class="isOpen('{{ $group }}') ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                            <ul class="overflow-hidden">
                                <div class="mt-0.5 ml-[18px] space-y-0.5 border-l border-white/10 pl-2">
                                    @foreach ($visible as $i)
                                        @php($url = is_array($i[1]) ? route($i[1][0], $i[1][1]) : route($i[1]))
                                        @php($active = request()->routeIs($i[2]) && (! $i[4] || request()->route('type') === $i[4]))
                                        <li><a href="{{ $url }}" @click="mobile = false" @if($active) aria-current="page" @endif @class(['flex items-center gap-2.5 rounded-md py-2 pr-2 pl-2.5 text-[13px] transition-colors', 'bg-brand-700 font-semibold text-white' => $active, 'text-brand-200 hover:bg-white/5 hover:text-white' => ! $active])>
                                            <x-icon :name="$i[5]" class="h-4 w-4 flex-none opacity-90" />
                                            <span class="truncate">{{ $i[0] }}</span>
                                        </a></li>
                                    @endforeach
                                </div>
                            </ul>
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Footer (stationary): profile, settings, sign out --}}
            <div class="flex-none border-t border-white/10 p-2.5">
                <div class="flex items-center gap-2.5 rounded-md px-1.5 py-1.5" :title="rail ? @js($user->name) : null">
                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-brand-700 text-sm font-semibold text-white">{{ $initials ?: 'U' }}</span>
                    <span class="min-w-0 flex-1" x-show="!rail">
                        <span class="block truncate text-sm font-semibold text-white">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-brand-300">{{ $user->isSuperAdmin() ? 'Super admin' : ($user->roles->pluck('name')->first() ?? 'Staff') }}</span>
                    </span>
                </div>
                <div class="mt-1 flex gap-1" :class="collapsed ? 'md:flex-col md:items-center' : ''">
                    @can('settings.manage')
                        <a href="{{ route('admin.settings') }}" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-md text-brand-200 hover:bg-white/10 hover:text-white" :class="collapsed ? 'md:w-9 md:flex-none' : ''" title="Settings"><x-icon name="settings" class="h-[18px] w-[18px] flex-none" /><span class="whitespace-nowrap text-xs" x-show="!rail">Settings</span></a>
                    @endcan
                    <a href="{{ route('home') }}" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-md text-brand-200 hover:bg-white/10 hover:text-white" :class="collapsed ? 'md:w-9 md:flex-none' : ''" title="View public site"><x-icon name="globe" class="h-[18px] w-[18px] flex-none" /><span class="whitespace-nowrap text-xs" x-show="!rail">Site</span></a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1" :class="collapsed ? 'md:flex-none' : ''">@csrf<button class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-md text-brand-200 hover:bg-rose-500/20 hover:text-white" :class="collapsed ? 'md:w-9' : ''" title="Sign out"><x-icon name="log-out" class="h-[18px] w-[18px] flex-none" /><span class="whitespace-nowrap text-xs" x-show="!rail">Sign out</span></button></form>
                </div>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out" :class="collapsed ? 'md:pl-[68px]' : 'md:pl-[260px]'">
            <header class="sticky top-0 z-20 flex h-16 flex-none items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 no-print">
                <button type="button" class="inline-flex h-10 w-10 flex-none items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 md:hidden" @click="mobile = true" data-no-loading aria-label="Open navigation">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
                <p class="min-w-0 flex-1 truncate text-sm text-slate-500">
                    @if ($title)<span class="font-semibold text-slate-800">{{ $title }}</span>@else<span class="hidden sm:inline">Signed in as </span><span class="font-medium text-slate-800">{{ $user->name }}</span>@endif
                </p>
                <div class="flex flex-none items-center gap-2">
                    <a href="{{ route('admin.manual') }}" class="btn-ghost btn-sm" title="Staff manual"><x-icon name="circle-help" class="h-4 w-4" /><span class="hidden md:inline">Help</span></a>
                    <form method="POST" action="{{ route('logout') }}" class="md:hidden">@csrf<button class="btn-secondary btn-sm"><x-icon name="log-out" class="h-4 w-4" /><span class="sr-only">Sign out</span></button></form>
                </div>
            </header>
            <main id="main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if ($title)<h1 class="mb-6 text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>@endif
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        window.adminNav = (activeGroup) => ({
            collapsed: false,
            mobile: false,
            desktop: true,
            groups: {},
            init() {
                // Default: collapsed rail on tablets (768–1023), full sidebar on desktop; remembered after that.
                let stored = null;
                try { stored = localStorage.getItem('espho.nav.collapsed'); } catch (e) {}
                this.collapsed = stored === null ? window.innerWidth < 1024 : stored === '1';
                try { this.groups = JSON.parse(localStorage.getItem('espho.nav.groups') || '{}') || {}; } catch (e) { this.groups = {}; }
                // Auto-expand the group that holds the current page.
                if (activeGroup) this.groups[activeGroup] = true;
                // The sidebar is fixed from 768px up; below that it becomes a slide-out drawer.
                const mq = window.matchMedia('(min-width: 768px)');
                this.desktop = mq.matches;
                mq.addEventListener('change', (e) => { this.desktop = e.matches; if (e.matches) this.mobile = false; });
            },
            // The narrow icon rail only applies when the sidebar is fixed; the mobile drawer is always expanded.
            get rail() { return this.collapsed && this.desktop; },
            isOpen(g) { return !!this.groups[g]; },
            toggle(g) {
                this.groups[g] = !this.groups[g];
                try { localStorage.setItem('espho.nav.groups', JSON.stringify(this.groups)); } catch (e) {}
            },
            toggleCollapsed() {
                this.collapsed = !this.collapsed;
                try { localStorage.setItem('espho.nav.collapsed', this.collapsed ? '1' : '0'); } catch (e) {}
            },
            // Clicking a group while collapsed re-opens the sidebar on that group.
            expandInto(g) {
                this.collapsed = false;
                try { localStorage.setItem('espho.nav.collapsed', '0'); } catch (e) {}
                this.groups[g] = true;
                try { localStorage.setItem('espho.nav.groups', JSON.stringify(this.groups)); } catch (e) {}
            },
        });
    </script>
</x-layouts.base>
