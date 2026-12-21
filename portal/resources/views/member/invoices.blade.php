<x-layouts.member title="Invoices & receipts">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Invoices & receipts</h1>
    @if ($invoices->isEmpty())
        <x-empty class="mt-6" title="No invoices yet">Invoices appear here once your application is approved or a renewal is due.</x-empty>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="table">
                <thead><tr><th>Invoice</th><th>Description</th><th>Amount</th><th>Status</th><th>Issued</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($invoices as $inv)
                        <tr>
                            <td class="font-mono">{{ $inv->number }}</td>
                            <td class="capitalize">{{ $inv->purpose }} membership</td>
                            <td class="font-medium">{{ money($inv->total_minor, $inv->currency) }}</td>
                            <td>{!! status_badge($inv->status) !!}</td>
                            <td>{{ local_date($inv->issued_on) }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('member.invoices.show', $inv) }}" class="{{ $inv->isPayable() ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $inv->isPayable() ? 'Pay' : 'View' }}</a>
                                @if ($inv->receipt)<a href="{{ route('member.receipts.show', $inv->receipt) }}" class="btn-ghost btn-sm">Receipt</a>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $invoices->links() }}</div>
    @endif
</x-layouts.member>
