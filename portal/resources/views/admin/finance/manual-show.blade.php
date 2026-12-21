<x-layouts.admin :title="ucfirst(str_replace('_', ' ', $req->kind)).' #'.$req->id">
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card p-6 xl:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Invoice</dt><dd><a class="link font-mono" href="{{ route('admin.finance.invoices.show', $req->invoice) }}">{{ $req->invoice->number }}</a> · {{ money($req->invoice->total_minor) }} {!! status_badge($req->invoice->status) !!}</dd></div>
                <div><dt class="text-slate-500">Member</dt><dd>{{ $req->invoice->user->profile?->full_name ?? $req->invoice->user->name }}</dd></div>
                <div><dt class="text-slate-500">Amount claimed</dt><dd class="font-semibold {{ $req->amount_minor !== $req->invoice->total_minor ? 'text-rose-700' : '' }}">{{ money($req->amount_minor) }} @if ($req->amount_minor !== $req->invoice->total_minor)(does not match invoice)@endif</dd></div>
                @if ($req->kind === 'bank_transfer')
                    <div><dt class="text-slate-500">Bank reference</dt><dd class="font-mono">{{ $req->bank_reference }}</dd></div>
                    <div><dt class="text-slate-500">Paid on</dt><dd>{{ local_date($req->paid_on) }}</dd></div>
                    <div><dt class="text-slate-500">Proof</dt><dd>@if ($req->proof_file_key)<a class="link" href="{{ route('admin.finance.manual.proof', $req) }}" target="_blank" rel="noopener">View proof</a>@else — @endif</dd></div>
                @endif
                @if ($req->explanation)<div class="sm:col-span-2"><dt class="text-slate-500">Explanation</dt><dd class="whitespace-pre-line">{{ $req->explanation }}</dd></div>@endif
            </dl>
            <h2 class="mt-6 font-semibold text-slate-900">Trail</h2>
            <ol class="mt-2 space-y-1 text-sm">
                <li>Submitted by {{ $req->submitter->name }} · {{ local_date($req->created_at, 'j M Y H:i') }}</li>
                @if ($req->reviewer)<li>Reviewed by {{ $req->reviewer->name }} · {{ local_date($req->reviewed_at, 'j M Y H:i') }} — {{ $req->review_note ?? $req->explanation }}</li>@endif
                @if ($req->approver)<li>{{ $req->status === 'approved' ? 'Approved' : 'Rejected' }} by {{ $req->approver->name }} · {{ local_date($req->decided_at, 'j M Y H:i') }} — {{ $req->decision_note }}</li>@endif
            </ol>
        </section>
        <aside class="space-y-6">
            <div class="card p-6 text-sm"><p>Status</p><div class="mt-1">{!! status_badge($req->status) !!}</div></div>
            @if ($req->status === 'submitted')
                @can('finance.operate')
                    <form method="POST" action="{{ route('admin.finance.manual.review', $req) }}" class="card space-y-3 p-6">
                        @csrf<p class="font-semibold">Finance officer review</p>
                        <x-select name="outcome" label="Outcome" :options="['recommend' => 'Evidence verified – send for approval', 'reject' => 'Reject']" />
                        <x-field name="note" type="textarea" label="Review note" rows="3" required />
                        <button class="btn-primary w-full">Record review</button>
                    </form>
                @endcan
            @elseif ($req->status === 'reviewed')
                @can('finance.approve')
                    <form method="POST" action="{{ route('admin.finance.manual.decide', $req) }}" class="card space-y-3 p-6">
                        @csrf<p class="font-semibold">Independent approval</p>
                        <p class="text-xs text-slate-500">You cannot approve a request you submitted or reviewed.</p>
                        <x-select name="decision" label="Decision" :options="['approve' => 'Approve', 'reject' => 'Reject']" />
                        <x-field name="note" type="textarea" label="Decision note" rows="3" required />
                        <button class="btn-primary w-full">Record decision</button>
                    </form>
                @endcan
            @endif
        </aside>
    </div>
</x-layouts.admin>
