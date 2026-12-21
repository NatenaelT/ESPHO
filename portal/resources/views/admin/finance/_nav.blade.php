<form method="GET" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <x-field name="from" type="date" label="From" :value="request('from', local_date($from ?? now()->startOfYear(), 'Y-m-d'))" />
    <x-field name="to" type="date" label="To" :value="request('to', local_date($to ?? now(), 'Y-m-d'))" />
    <button class="btn-primary">Apply</button>
    @can('finance.export')
        <div class="ml-auto flex flex-wrap gap-2">
            @foreach (['invoices', 'receipts', 'payments'] as $t)<a class="btn-secondary btn-sm" href="{{ route('admin.finance.export', [$t] + request()->only('from', 'to')) }}">Export {{ $t }} CSV</a>@endforeach
        </div>
    @endcan
</form>
