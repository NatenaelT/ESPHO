<x-layouts.admin title="Dashboard">
    @isset($membershipCounts)
        <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Membership</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-stat label="Active members" :value="number_format($membershipCounts['active'] ?? 0)" tone="leaf" :href="route('admin.members.index', ['status' => 'active'])" />
            <x-stat label="Pending (awaiting payment)" :value="number_format($membershipCounts['pending'] ?? 0)" tone="amber" :href="route('admin.members.index', ['status' => 'pending'])" />
            <x-stat label="Expired" :value="number_format($membershipCounts['expired'] ?? 0)" tone="rose" :href="route('admin.members.index', ['status' => 'expired'])" />
            <x-stat label="Applications to review" :value="number_format($queue)" :href="Gate::allows('applications.review') ? route('admin.applications.index') : null" />
        </div>
        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <section class="card p-5 xl:col-span-2">
                <h3 class="font-semibold text-slate-900">By category</h3>
                @if ($byCategory->isEmpty())<p class="mt-3 text-sm text-slate-500">No memberships yet.</p>@else
                <div class="mt-3 overflow-x-auto"><table class="table"><thead><tr><th>Category</th>@foreach (\App\Models\Membership::STATUSES as $s)<th class="text-right">{{ ucfirst($s) }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">@foreach ($byCategory as $name => $rows)<tr><td class="font-medium">{{ $name }}</td>@foreach (\App\Models\Membership::STATUSES as $s)<td class="text-right">{{ $rows->firstWhere('status', $s)?->total ?? 0 }}</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
            </section>
            <section class="card p-5">
                <h3 class="font-semibold text-slate-900">Active by region</h3>
                @php($max = max(1, $byRegion->max('total') ?? 1))
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($byRegion as $r)<li><div class="flex justify-between"><span>{{ $r->region ?? 'Not set' }}</span><span class="font-medium">{{ $r->total }}</span></div><div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-600" style="width: {{ round($r->total / $max * 100) }}%"></div></div></li>
                    @empty<li class="text-slate-500">No data yet.</li>@endforelse
                </ul>
            </section>
        </div>
        <section class="card mt-6 p-5">
            <h3 class="font-semibold text-slate-900">Renewals due in the next 30 days</h3>
            @if ($upcomingRenewals->isEmpty())<p class="mt-3 text-sm text-slate-500">None.</p>@else
            <ul class="mt-3 divide-y divide-slate-100 text-sm">@foreach ($upcomingRenewals as $m)<li class="flex justify-between py-2"><a class="link" href="{{ route('admin.members.show', $m->user) }}">{{ $m->user->profile?->full_name ?? $m->user->name }}</a><span>{{ local_date($m->ends_on) }}</span></li>@endforeach</ul>@endif
        </section>
    @endisset

    @isset($openInvoices)
        <h2 class="mt-8 text-sm font-semibold tracking-wide text-slate-500 uppercase">Finance</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-stat label="Collected this month" :value="money($collectedMonth)" tone="leaf" :href="route('admin.finance.dashboard')" />
            <x-stat label="Open invoices" :value="number_format($openInvoices)" :hint="money($openInvoicesTotal).' outstanding'" :href="route('admin.finance.invoices', ['status' => 'open'])" />
            <x-stat label="Transfers / waivers to process" :value="number_format($manualPending)" tone="amber" :href="route('admin.finance.manual')" />
            <x-stat label="Payment exceptions" :value="number_format($exceptions)" tone="rose" :href="route('admin.finance.payments', ['state' => 'mismatch'])" />
        </div>
    @endisset

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @isset($inReview)<x-stat label="News awaiting review" :value="$inReview" :href="route('admin.content.index', ['posts', 'status' => 'in_review'])" />@endisset
        @isset($newMessages)<x-stat label="New messages" :value="$newMessages" :href="route('admin.messages.index')" />@endisset
    </div>
</x-layouts.admin>
