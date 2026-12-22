@php($hour = (int) now(config('society.timezone'))->format('G'))
@php($tones = ['brand' => 'bg-brand-100 text-brand-700', 'amber' => 'bg-amber-100 text-amber-700', 'rose' => 'bg-rose-100 text-rose-700', 'leaf' => 'bg-leaf-100 text-leaf-700', 'slate' => 'bg-slate-100 text-slate-700'])
<x-layouts.admin>
    <div x-data="{ editing: false }">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-slate-500">{{ $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening') }}, {{ strtok(auth()->user()->name, ' ') }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Your dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">Showing what your role covers: {{ auth()->user()->isSuperAdmin() ? 'everything' : auth()->user()->roles->pluck('name')->join(', ') }}.</p>
            </div>
            <button type="button" class="btn-secondary btn-sm" @click="editing = !editing" data-no-loading><x-icon name="settings-2" class="h-4 w-4" /><span x-text="editing ? 'Close' : 'Customise'"></span></button>
        </div>
        @include('partials.dashboard-customise', ['layout' => $layout])

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach ($layout['order'] as $key)
                @continue(in_array($key, $layout['hidden'], true))
                @switch($key)
                    @case('todo')
                        <section class="card p-5 xl:col-span-2" aria-labelledby="w-todo">
                            <h2 id="w-todo" class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="list-checks" class="h-5 w-5 text-brand-700" />Your to-do list</h2>
                            @php($open = collect($todo)->where('count', '>', 0))
                            @if ($open->isEmpty())
                                <p class="mt-3 flex items-center gap-2 rounded-lg bg-leaf-50 px-3 py-2 text-sm text-leaf-700"><x-icon name="circle-check" class="h-4 w-4" />All clear. Nothing is waiting for you.</p>
                            @endif
                            <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($todo as $t)
                                    <li><a href="{{ $t['url'] }}" class="flex items-center gap-3 rounded-xl border p-3 transition hover:shadow-sm {{ $t['count'] ? 'border-slate-200 bg-white' : 'border-dashed border-slate-200 opacity-70' }}">
                                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $tones[$t['tone']] ?? $tones['brand'] }}"><x-icon :name="$t['icon']" /></span>
                                        <span class="min-w-0 flex-1 text-sm font-medium text-slate-700">{{ $t['label'] }}</span>
                                        <span class="text-xl font-bold {{ $t['count'] ? 'text-slate-900' : 'text-slate-300' }}">{{ $t['count'] }}</span>
                                    </a></li>
                                @endforeach
                            </ul>
                        </section>
                        @break

                    @case('quick')
                        @php($actions = array_filter([
                            Gate::allows('members.manage') ? ['Add member', 'user-plus', route('admin.members.create')] : null,
                            Gate::allows('applications.review') ? ['Review applications', 'clipboard-list', route('admin.applications.index')] : null,
                            Gate::allows('content.edit') ? ['Write news', 'newspaper', route('admin.content.create', 'posts')] : null,
                            Gate::allows('content.edit') ? ['New event', 'calendar-days', route('admin.content.create', 'events')] : null,
                            Gate::allows('content.edit') ? ['Upload pictures', 'image-plus', route('admin.media.index')] : null,
                            Gate::allows('finance.view') ? ['Open invoices', 'file-text', route('admin.finance.invoices', ['status' => 'open'])] : null,
                            Gate::allows('finance.export') ? ['Finance report', 'download', route('admin.finance.dashboard')] : null,
                            Gate::allows('site.design') ? ['Change theme', 'palette', route('admin.appearance')] : null,
                            Gate::allows('site.design') ? ['Edit menus', 'list-tree', route('admin.menus.index')] : null,
                            Gate::allows('support.manage') ? ['Answer support', 'life-buoy', route('admin.messages.index')] : null,
                            Gate::allows('roles.manage') ? ['Give someone access', 'user-check', route('admin.users.index')] : null,
                            ['Staff manual', 'book-open-check', route('admin.manual')],
                        ]))
                        <section class="card p-5 xl:col-span-2" aria-labelledby="w-quick">
                            <h2 id="w-quick" class="font-semibold text-slate-900">Quick actions</h2>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($actions as [$label, $ic, $url])<li><a href="{{ $url }}" class="inline-flex min-h-10 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800"><x-icon :name="$ic" class="h-4 w-4" />{{ $label }}</a></li>@endforeach
                            </ul>
                        </section>
                        @break

                    @case('membership')
                        <section class="xl:col-span-2" aria-labelledby="w-ms">
                            <h2 id="w-ms" class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Membership</h2>
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                                <x-stat label="Active members" :value="number_format($membershipCounts['active'] ?? 0)" tone="leaf" :href="route('admin.members.index', ['status' => 'active'])" />
                                <x-stat label="Pending (awaiting payment)" :value="number_format($membershipCounts['pending'] ?? 0)" tone="amber" :href="route('admin.members.index', ['status' => 'pending'])" />
                                <x-stat label="Expired" :value="number_format($membershipCounts['expired'] ?? 0)" tone="rose" :href="route('admin.members.index', ['status' => 'expired'])" />
                                <x-stat label="Applications to review" :value="number_format($queue)" :href="Gate::allows('applications.review') ? route('admin.applications.index') : null" />
                            </div>
                        </section>
                        @break

                    @case('growth')
                        <section class="card p-5" aria-labelledby="w-growth">
                            <div class="flex items-center justify-between gap-2"><h2 id="w-growth" class="font-semibold text-slate-900">Memberships started or renewed</h2>
                                <span class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">@foreach ([6, 12] as $m)<a href="{{ route('admin.dashboard', ['months' => $m]) }}" class="rounded-md px-2 py-1 {{ $months === $m ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500' }}">{{ $m }} months</a>@endforeach</span></div>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format(collect($growth)->sum('value')) }} <span class="text-sm font-normal text-slate-500">in {{ $months }} months</span></p>
                            <x-bar-chart class="mt-4" :series="$growth" label="Memberships started or renewed per month" />
                        </section>
                        @break

                    @case('categories')
                        <section class="card p-5" aria-labelledby="w-cat">
                            <h2 id="w-cat" class="font-semibold text-slate-900">Members by level</h2>
                            @if ($byCategory->isEmpty())<p class="mt-3 text-sm text-slate-500">No memberships yet.</p>@else
                            <div class="mt-3 overflow-x-auto"><table class="table"><thead><tr><th>Level</th>@foreach (\App\Models\Membership::STATUSES as $s)<th class="text-right">{{ ucfirst($s) }}</th>@endforeach</tr></thead>
                                <tbody class="divide-y divide-slate-100">@foreach ($byCategory as $name => $rows)<tr><td class="font-medium">{{ $name }}</td>@foreach (\App\Models\Membership::STATUSES as $s)<td class="text-right">{{ $rows->firstWhere('status', $s)?->total ?? 0 }}</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
                        </section>
                        @break

                    @case('regions')
                        <section class="card p-5" aria-labelledby="w-reg">
                            <h2 id="w-reg" class="font-semibold text-slate-900">Active members by region</h2>
                            @php($max = max(1, $byRegion->max('total') ?? 1))
                            <ul class="mt-3 space-y-2 text-sm">
                                @forelse ($byRegion as $r)<li><a class="block rounded hover:bg-slate-50" href="{{ route('admin.members.index', ['status' => 'active', 'region' => $r->region]) }}"><div class="flex justify-between"><span>{{ $r->region ?? 'Not set' }}</span><span class="font-medium">{{ $r->total }}</span></div><div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-600" style="width: {{ round($r->total / $max * 100) }}%"></div></div></a></li>
                                @empty<li class="text-slate-500">No data yet.</li>@endforelse
                            </ul>
                        </section>
                        @break

                    @case('renewals')
                        <section class="card p-5" aria-labelledby="w-ren">
                            <h2 id="w-ren" class="font-semibold text-slate-900">Renewals due in the next 30 days</h2>
                            @if ($upcomingRenewals->isEmpty())<p class="mt-3 text-sm text-slate-500">None.</p>@else
                            <ul class="mt-3 divide-y divide-slate-100 text-sm">@foreach ($upcomingRenewals as $m)<li class="flex justify-between py-2"><a class="link" href="{{ route('admin.members.show', $m->user) }}">{{ $m->user->profile?->full_name ?? $m->user->name }}</a><span>{{ local_date($m->ends_on) }}</span></li>@endforeach</ul>@endif
                        </section>
                        @break

                    @case('finance')
                        <section class="xl:col-span-2" aria-labelledby="w-fin">
                            <h2 id="w-fin" class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Finance</h2>
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                                <x-stat label="Collected this month" :value="money($collectedMonth)" tone="leaf" :href="route('admin.finance.dashboard')" />
                                <x-stat label="Open invoices" :value="number_format($openInvoices)" :hint="money($openInvoicesTotal).' outstanding'" :href="route('admin.finance.invoices', ['status' => 'open'])" />
                                <x-stat label="Transfers / waivers to process" :value="number_format($manualPending)" tone="amber" :href="route('admin.finance.manual')" />
                                <x-stat label="Payment exceptions" :value="number_format($exceptions)" tone="rose" :href="route('admin.finance.payments', ['state' => 'mismatch'])" />
                            </div>
                        </section>
                        @break

                    @case('revenue')
                        <section class="card p-5" aria-labelledby="w-rev">
                            <div class="flex items-center justify-between gap-2"><h2 id="w-rev" class="font-semibold text-slate-900">Money collected</h2>
                                <span class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">@foreach ([6, 12] as $m)<a href="{{ route('admin.dashboard', ['months' => $m]) }}" class="rounded-md px-2 py-1 {{ $months === $m ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500' }}">{{ $m }} months</a>@endforeach</span></div>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ money(collect($revenue)->sum('value')) }} <span class="text-sm font-normal text-slate-500">in {{ $months }} months</span></p>
                            <x-bar-chart class="mt-4" :series="$revenue" label="Money collected per month" />
                        </section>
                        @break

                    @case('content')
                        <section class="card p-5" aria-labelledby="w-content">
                            <h2 id="w-content" class="font-semibold text-slate-900">Website content</h2>
                            <div class="mt-3 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                                @foreach (['pages' => 'Pages', 'posts' => 'News', 'events' => 'Events', 'resources' => 'Resources'] as $k => $l)
                                    <a href="{{ route('admin.content.index', $k) }}" class="rounded-xl bg-slate-50 p-3 hover:bg-brand-50"><p class="text-slate-500">{{ $l }}</p><p class="text-xl font-bold text-slate-900">{{ $content[$k]['published'] ?? 0 }}</p>
                                        <p class="text-xs text-slate-500">{{ $content[$k]['in_review'] ?? 0 }} in review · {{ $content[$k]['draft'] ?? 0 }} drafts</p></a>
                                @endforeach
                            </div>
                            <ul class="mt-4 divide-y divide-slate-100 text-sm">@foreach ($recentContent as $p)<li class="flex items-center justify-between gap-2 py-2"><a class="link truncate" href="{{ route('admin.content.edit', ['posts', $p->id]) }}">{{ $p->title }}</a>{!! status_badge($p->status) !!}</li>@endforeach</ul>
                        </section>
                        @break

                    @case('traffic')
                        <section class="card p-5" aria-labelledby="w-traffic">
                            <div class="flex items-center justify-between"><h2 id="w-traffic" class="font-semibold text-slate-900">Website visitors (14 days)</h2><a href="{{ route('admin.analytics') }}" class="link text-sm">Full analytics</a></div>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format(collect($traffic)->sum('value')) }} <span class="text-sm font-normal text-slate-500">visitor-days</span></p>
                            <x-bar-chart class="mt-4" :series="$traffic" label="Visitors per day" />
                        </section>
                        @break

                    @case('support')
                        <section class="card p-5" aria-labelledby="w-sup">
                            <div class="flex items-center justify-between"><h2 id="w-sup" class="font-semibold text-slate-900">Messages and support requests</h2><a href="{{ route('admin.messages.index') }}" class="link text-sm">All</a></div>
                            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                                @forelse ($tickets as $t)<li class="flex items-center justify-between gap-2 py-2"><a href="{{ route('admin.messages.show', $t) }}" class="min-w-0"><span class="block truncate font-medium text-slate-900 hover:text-brand-700">{{ $t->subject }}</span><span class="text-xs text-slate-500">{{ $t->name }} · {{ $t->created_at->diffForHumans() }}</span></a>{!! status_badge($t->status) !!}</li>
                                @empty<li class="py-2 text-slate-500">No open messages.</li>@endforelse
                            </ul>
                        </section>
                        @break

                    @case('events')
                        <section class="card p-5" aria-labelledby="w-ev">
                            <div class="flex items-center justify-between"><h2 id="w-ev" class="font-semibold text-slate-900">Upcoming events</h2><a href="{{ route('admin.registrations.index') }}" class="link text-sm">Registrations</a></div>
                            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                                @forelse ($upcomingEvents as $e)<li class="flex items-center justify-between gap-2 py-2"><span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $e->title }}</span><span class="text-xs text-slate-500">{{ local_date($e->starts_at, 'D j M, H:i') }}</span></span>
                                    @if ($e->registration_mode === 'internal')<a class="whitespace-nowrap rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800" href="{{ route('admin.registrations.index', ['event' => $e->id]) }}">{{ $e->registrations_count }}{{ $e->capacity ? ' / '.$e->capacity : '' }} registered</a>@else<span class="text-xs text-slate-400">{{ $e->registration_mode === 'none' ? 'No registration' : 'External' }}</span>@endif</li>
                                @empty<li class="py-2 text-slate-500">No upcoming events.</li>@endforelse
                            </ul>
                        </section>
                        @break

                    @case('security')
                        <section class="card p-5" aria-labelledby="w-sec">
                            <div class="flex items-center justify-between"><h2 id="w-sec" class="font-semibold text-slate-900">Security</h2><a href="{{ route('admin.security.index') }}" class="link text-sm">Sessions</a></div>
                            <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                <a href="{{ route('admin.security.index') }}" class="rounded-xl bg-slate-50 p-3 hover:bg-brand-50"><p class="text-slate-500">Signed in now</p><p class="text-2xl font-bold text-slate-900">{{ $security['online'] }}</p></a>
                                <a href="{{ route('admin.security.history', ['tab' => 'failed']) }}" class="rounded-xl bg-slate-50 p-3 hover:bg-brand-50"><p class="text-slate-500">Failed sign-ins (24 h)</p><p class="text-2xl font-bold {{ $security['failed'] > 20 ? 'text-rose-700' : 'text-slate-900' }}">{{ $security['failed'] }}</p></a>
                            </div>
                        </section>
                        @break
                @endswitch
            @endforeach
        </div>
    </div>
</x-layouts.admin>
