<x-layouts.admin :title="'Invoice '.$invoice->number">
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Member</dt><dd class="font-medium">{{ $invoice->user->profile?->full_name ?? $invoice->user->name }}</dd></div>
                    <div><dt class="text-slate-500">Total</dt><dd class="text-lg font-bold">{{ money($invoice->total_minor, $invoice->currency) }}</dd></div>
                    <div><dt class="text-slate-500">Status</dt><dd>{!! status_badge($invoice->status) !!}</dd></div>
                    <div><dt class="text-slate-500">Purpose</dt><dd class="capitalize">{{ $invoice->purpose }} · {{ $invoice->category?->name }}</dd></div>
                    <div><dt class="text-slate-500">Issued / due</dt><dd>{{ local_date($invoice->issued_on) }} / {{ local_date($invoice->due_on) }}</dd></div>
                    <div><dt class="text-slate-500">Fee version</dt><dd class="text-xs">#{{ $invoice->fee_snapshot['id'] ?? '—' }} from {{ $invoice->fee_snapshot['effective_from'] ?? '—' }}</dd></div>
                </dl>
            </section>
            <section class="card overflow-x-auto p-0">
                <h2 class="px-6 pt-5 font-semibold text-slate-900">Payment attempts</h2>
                <table class="table mt-3"><thead><tr><th>Reference</th><th>Gateway</th><th class="text-right">Amount</th><th>State</th><th>Created</th><th>Note</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
                    @forelse ($invoice->attempts as $a)<tr><td class="font-mono text-xs">{{ $a->reference }}<br><span class="text-slate-400">{{ $a->gateway_reference }}</span></td><td>{{ $a->gateway }}</td><td class="text-right">{{ money($a->amount_minor) }}</td><td>{!! status_badge($a->state) !!}</td><td>{{ local_date($a->created_at, 'j M H:i') }}</td><td class="text-xs">{{ $a->failure_reason }}</td>
                        <td>@if ($a->isOpen())@can('finance.operate')<form method="POST" action="{{ route('admin.finance.payments.verify', $a) }}">@csrf<button class="btn-secondary btn-sm">Verify now</button></form>@endcan @endif</td></tr>
                    @empty<tr><td colspan="7" class="text-slate-500">No attempts.</td></tr>@endforelse
                </tbody></table>
            </section>
            @if ($invoice->manualRequests->isNotEmpty())
                <section class="card p-6"><h2 class="font-semibold text-slate-900">Transfers & waivers</h2>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">@foreach ($invoice->manualRequests as $r)<li class="flex justify-between py-2"><a class="link" href="{{ route('admin.finance.manual.show', $r) }}">{{ ucfirst(str_replace('_', ' ', $r->kind)) }} #{{ $r->id }}</a>{!! status_badge($r->status) !!}</li>@endforeach</ul></section>
            @endif
        </div>
        <aside class="space-y-6">
            @if ($invoice->receipt)
                <div class="card p-6 text-sm">
                    <p class="font-semibold">Receipt {{ $invoice->receipt->number }}</p>
                    <p class="text-slate-500">{{ local_date($invoice->receipt->issued_at, 'j M Y H:i') }} · {{ $invoice->receipt->method }}</p>
                    @foreach ($invoice->receipt->refunds as $rf)<p class="mt-2">Refund {{ money($rf->amount_minor) }} {!! status_badge($rf->status) !!}</p>@endforeach
                    @can('finance.operate')
                        <form method="POST" action="{{ route('admin.finance.refunds.request', $invoice->receipt) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                            @csrf<p class="font-semibold">Prepare refund request</p>
                            <x-field name="amount" label="Amount (ETB)" inputmode="decimal" required />
                            <x-field name="reason" type="textarea" label="Reason and evidence" rows="3" required />
                            <button class="btn-secondary w-full">Send for approval</button>
                        </form>
                    @endcan
                </div>
            @endif
            @if ($invoice->status === 'open')
                @can('finance.operate')
                    <form method="POST" action="{{ route('admin.finance.invoices.waiver', $invoice) }}" class="card space-y-3 p-6">
                        @csrf<p class="font-semibold">Request waiver</p>
                        <x-field name="explanation" type="textarea" label="Justification (policy reference)" rows="3" required />
                        <button class="btn-secondary w-full">Send for independent approval</button>
                    </form>
                    <form method="POST" action="{{ route('admin.finance.invoices.void', $invoice) }}" class="card space-y-3 p-6" data-confirm="Void this invoice?">
                        @csrf<p class="font-semibold">Void invoice</p>
                        <x-field name="reason" label="Reason" required />
                        <button class="btn-danger w-full">Void</button>
                    </form>
                @endcan
            @endif
        </aside>
    </div>
</x-layouts.admin>
