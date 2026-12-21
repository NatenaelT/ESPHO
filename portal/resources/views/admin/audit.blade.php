<x-layouts.admin title="Audit log">
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <x-field name="action" label="Action starts with" :value="request('action')" placeholder="e.g. invoice., role, payment." />
        <x-field name="entity" label="Entity" :value="request('entity')" placeholder="e.g. Invoice" />
        <button class="btn-primary">Filter</button>
    </form>
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Time (EAT)</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details (redacted)</th><th>IP</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse ($logs as $l)<tr><td class="whitespace-nowrap">{{ local_date($l->created_at, 'j M Y H:i:s') }}</td><td>{{ $l->actor?->name ?? 'system' }}</td><td class="font-mono text-xs">{{ $l->action }}</td><td class="text-xs">{{ $l->entity_type }} {{ $l->entity_id ? '#'.$l->entity_id : '' }}</td>
            <td class="max-w-md"><code class="block truncate text-xs text-slate-600" title="{{ json_encode($l->changes) }}">{{ $l->changes ? json_encode($l->changes, JSON_UNESCAPED_UNICODE) : '' }}</code></td><td class="text-xs">{{ $l->ip_address }}</td></tr>
        @empty<tr><td colspan="6" class="text-slate-500">No entries.</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.admin>
