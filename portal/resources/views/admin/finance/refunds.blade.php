<x-layouts.admin title="Refunds">
    <p class="mb-4 text-sm text-slate-600">Refunds are prepared by a finance officer from the invoice page, approved independently by a finance approver, then marked processed once paid back.</p>
    @if ($refunds->isEmpty())<x-empty title="No refunds" />@else
    <div class="space-y-4">
        @foreach ($refunds as $r)
            <div class="card grid gap-4 p-5 lg:grid-cols-[1fr_320px]">
                <div class="text-sm">
                    <div class="flex flex-wrap items-center gap-3"><span class="font-semibold">{{ money($r->amount_minor) }}</span>{!! status_badge($r->status) !!}<span class="text-slate-500">Receipt {{ $r->receipt->number }} · {{ $r->receipt->user->name }}</span></div>
                    <p class="mt-2">{{ $r->reason }}</p>
                    <p class="mt-2 text-xs text-slate-500">Requested by {{ $r->requester->name }} {{ local_date($r->created_at, 'j M Y') }}@if ($r->approver) · decided by {{ $r->approver->name }} — {{ $r->decision_note }}@endif @if ($r->external_reference) · ref {{ $r->external_reference }}@endif</p>
                </div>
                <div>
                    @if ($r->status === 'requested')
                        @can('finance.approve')
                            <form method="POST" action="{{ route('admin.finance.refunds.decide', $r) }}" class="space-y-2">@csrf
                                <x-field name="note" label="Decision note" required />
                                <div class="flex gap-2"><button name="decision" value="approve" class="btn-primary btn-sm">Approve</button><button name="decision" value="reject" class="btn-secondary btn-sm">Reject</button></div></form>
                        @endcan
                    @elseif ($r->status === 'approved')
                        @can('finance.operate')
                            <form method="POST" action="{{ route('admin.finance.refunds.processed', $r) }}" class="space-y-2">@csrf
                                <x-field name="external_reference" label="Refund transaction reference" required />
                                <button class="btn-primary btn-sm">Mark processed</button></form>
                        @endcan
                    @endif
                </div>
            </div>
        @endforeach
    </div><div class="mt-4">{{ $refunds->links() }}</div>@endif
</x-layouts.admin>
