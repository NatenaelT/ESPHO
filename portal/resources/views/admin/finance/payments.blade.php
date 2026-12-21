<x-layouts.admin title="Payment attempts">
    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_180px_auto] sm:items-end">
        <x-field name="q" label="Reference" :value="request('q')" />
        <x-select name="state" label="State" :options="array_combine(['created','pending','verified','failed','canceled','expired','mismatch'], ['Created','Pending','Verified','Failed','Canceled','Expired','Mismatch'])" :value="request('state')" placeholder="All" />
        <button class="btn-primary">Filter</button>
    </form>
    @if ($attempts->isEmpty())<x-empty title="No payment attempts" />@else
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Reference</th><th>Invoice</th><th>Member</th><th>Gateway</th><th class="text-right">Amount</th><th>State</th><th>Verified</th><th>Note</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($attempts as $a)<tr><td class="font-mono text-xs">{{ $a->reference }}</td><td><a class="link font-mono text-xs" href="{{ route('admin.finance.invoices.show', $a->invoice) }}">{{ $a->invoice->number }}</a></td><td>{{ $a->invoice->user->name }}</td><td>{{ $a->gateway }}</td><td class="text-right">{{ money($a->amount_minor) }}</td><td>{!! status_badge($a->state) !!}</td><td>{{ $a->verified_at ? local_date($a->verified_at, 'j M H:i') : '—' }}</td><td class="max-w-xs text-xs">{{ $a->failure_reason }}</td>
            <td>@if ($a->isOpen())@can('finance.operate')<form method="POST" action="{{ route('admin.finance.payments.verify', $a) }}">@csrf<button class="btn-secondary btn-sm">Verify</button></form>@endcan @endif</td></tr>@endforeach
    </tbody></table></div><div class="mt-4">{{ $attempts->links() }}</div>@endif
</x-layouts.admin>
