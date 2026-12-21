<x-layouts.admin title="Invoices">
    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_160px_160px_auto] sm:items-end">
        <x-field name="q" label="Search number, name or email" :value="request('q')" />
        <x-select name="status" label="Status" :options="['open' => 'Open', 'paid' => 'Paid', 'waived' => 'Waived', 'void' => 'Void', 'refunded' => 'Refunded']" :value="request('status')" placeholder="All" />
        <x-select name="purpose" label="Purpose" :options="['new' => 'New', 'renewal' => 'Renewal']" :value="request('purpose')" placeholder="All" />
        <button class="btn-primary">Filter</button>
    </form>
    @if ($invoices->isEmpty())<x-empty title="No invoices" />@else
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Number</th><th>Member</th><th>Purpose</th><th class="text-right">Total</th><th>Status</th><th>Issued</th><th>Due</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($invoices as $i)<tr><td class="font-mono">{{ $i->number }}</td><td>{{ $i->user->name }}</td><td class="capitalize">{{ $i->purpose }}</td><td class="text-right">{{ money($i->total_minor) }}</td><td>{!! status_badge($i->status) !!}</td><td>{{ local_date($i->issued_on) }}</td><td>{{ local_date($i->due_on) }}</td><td><a class="btn-secondary btn-sm" href="{{ route('admin.finance.invoices.show', $i) }}">Open</a></td></tr>@endforeach
    </tbody></table></div><div class="mt-4">{{ $invoices->links() }}</div>@endif
</x-layouts.admin>
