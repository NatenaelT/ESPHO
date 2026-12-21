<x-layouts.admin title="Finance overview">
    @include('admin.finance._nav')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Dues invoiced (accrued)" :value="money($accrued)" tone="slate" hint="Open and paid invoices issued in range" />
        <x-stat label="Gross collections" :value="money($gross)" tone="leaf" hint="Receipts issued in range" />
        <x-stat label="Verified via gateway" :value="money($gatewayVerified)" hint="Server-verified online payments" />
        <x-stat label="Refunds processed" :value="money($refunded)" tone="rose" />
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Settled gross" :value="money($settledGross)" tone="slate" />
        <x-stat label="Gateway fees" :value="money($settledFees)" tone="amber" />
        <x-stat label="Net settled to bank" :value="money($settledNet)" tone="leaf" />
        <x-stat label="Verified, not yet settled" :value="money($unsettled)" tone="amber" :href="route('admin.finance.settlements')" />
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <x-stat label="Outstanding (all open invoices)" :value="money($outstanding)" tone="amber" :href="route('admin.finance.invoices', ['status' => 'open'])" />
        <x-stat label="Waivers granted in range" :value="$waived" tone="slate" />
    </div>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Collections by method</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">@forelse ($byMethod as $m)<li class="flex justify-between py-2"><span>{{ $m->method }}</span><span>{{ $m->n }} · {{ money($m->total) }}</span></li>@empty<li class="py-2 text-slate-500">No collections in range.</li>@endforelse</ul>
        </section>
        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Exceptions needing review</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">@forelse ($exceptions as $a)<li class="flex justify-between gap-2 py-2"><span><span class="font-mono">{{ $a->reference }}</span> · {{ $a->invoice->number }}</span><span class="text-right">{!! status_badge($a->state) !!}<br><span class="text-xs text-slate-500">{{ $a->failure_reason }}</span></span></li>@empty<li class="py-2 text-slate-500">No exceptions.</li>@endforelse</ul>
        </section>
    </div>
</x-layouts.admin>
