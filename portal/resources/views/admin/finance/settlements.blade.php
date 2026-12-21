<x-layouts.admin title="Settlements & reconciliation">
    <div class="grid gap-6 xl:grid-cols-2">
        <section class="card overflow-x-auto p-0">
            <h2 class="px-6 pt-5 font-semibold text-slate-900">Recorded settlements</h2>
            <table class="table mt-3"><thead><tr><th>Batch</th><th>Date</th><th class="text-right">Gross</th><th class="text-right">Fee</th><th class="text-right">Net</th><th>Payments</th><th>Status</th></tr></thead><tbody class="divide-y divide-slate-100">
                @forelse ($settlements as $s)<tr><td class="font-mono text-xs">{{ $s->batch_reference }}</td><td>{{ local_date($s->settled_on) }}</td><td class="text-right">{{ money($s->gross_minor) }}</td><td class="text-right">{{ money($s->fee_minor) }}</td><td class="text-right">{{ money($s->net_minor) }}</td><td>{{ $s->items_count }}</td><td>{!! status_badge($s->status) !!}</td></tr>
                @empty<tr><td colspan="7" class="text-slate-500">None recorded.</td></tr>@endforelse
            </tbody></table>
            <div class="p-4">{{ $settlements->links() }}</div>
        </section>
        @can('finance.operate')
        <form method="POST" action="{{ route('admin.finance.settlements.store') }}" class="card space-y-4 p-6">
            @csrf
            <h2 class="font-semibold text-slate-900">Record a settlement from the Chapa dashboard / bank statement</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="batch_reference" label="Settlement batch reference" required />
                <x-field name="settled_on" type="date" label="Settled on" required />
                <x-field name="fee" label="Gateway fees (ETB)" inputmode="decimal" required value="0" />
                <x-field name="net" label="Net received (ETB)" inputmode="decimal" required />
                <div class="sm:col-span-2"><x-field name="bank_reference" label="Bank statement reference" /></div>
            </div>
            <fieldset><legend class="label">Verified payments included</legend>
                @if ($unsettled->isEmpty())<p class="text-sm text-slate-500">No unsettled verified payments.</p>@else
                <div class="max-h-72 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-3 text-sm">
                    @foreach ($unsettled as $a)<label class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><input type="checkbox" name="attempts[]" value="{{ $a->id }}" class="h-4 w-4"> <span class="font-mono text-xs">{{ $a->reference }}</span> · {{ $a->invoice->number }}</span><span>{{ money($a->amount_minor) }} · {{ local_date($a->verified_at) }}</span></label>@endforeach
                </div>@endif
            </fieldset>
            <x-field name="notes" type="textarea" label="Notes" rows="2" />
            <p class="text-xs text-slate-500">Status is “matched” when gross − fees = net; otherwise “discrepancy” for manual review.</p>
            <button class="btn-primary" @disabled($unsettled->isEmpty())>Record settlement</button>
        </form>
        @endcan
    </div>
</x-layouts.admin>
