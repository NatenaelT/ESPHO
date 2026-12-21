<x-layouts.admin title="Bank transfers & waivers">
    <nav class="mb-4 flex flex-wrap gap-2">@foreach (['open' => 'To process', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $v)<a href="{{ route('admin.finance.manual', ['status' => $k]) }}" class="btn-sm {{ request('status', 'open') === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $v }}</a>@endforeach</nav>
    @if ($requests->isEmpty())<x-empty title="Nothing to process" />@else
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>#</th><th>Type</th><th>Invoice</th><th>Member</th><th class="text-right">Amount</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($requests as $r)<tr><td>{{ $r->id }}</td><td>{{ ucfirst(str_replace('_', ' ', $r->kind)) }}</td><td class="font-mono text-xs">{{ $r->invoice->number }}</td><td>{{ $r->invoice->user->name }}</td><td class="text-right">{{ money($r->amount_minor) }}</td><td>{!! status_badge($r->status) !!}</td><td>{{ local_date($r->created_at) }}</td><td><a class="btn-secondary btn-sm" href="{{ route('admin.finance.manual.show', $r) }}">Open</a></td></tr>@endforeach
    </tbody></table></div><div class="mt-4">{{ $requests->links() }}</div>@endif
</x-layouts.admin>
