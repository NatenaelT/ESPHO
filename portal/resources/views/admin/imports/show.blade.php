<x-layouts.admin :title="'Import: '.$batch->original_name">
    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat label="Rows" :value="$batch->row_count" tone="slate" />
        <x-stat label="Ready to import" :value="$batch->valid_count" tone="leaf" />
        <x-stat label="Errors / conflicts" :value="$batch->conflict_count" tone="rose" />
        <x-stat label="Status" :value="ucfirst($batch->status)" tone="slate" />
    </div>
    @if ($batch->status === 'previewed')
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5">
            <form method="POST" action="{{ route('admin.imports.commit', $batch) }}" class="flex flex-wrap items-center gap-4">
                @csrf
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" class="h-4 w-4"> I have validated these rows against the society's records</label>
                <button class="btn-primary" @disabled($batch->valid_count === 0)>Import {{ $batch->valid_count }} valid row(s)</button>
            </form>
            <form method="POST" action="{{ route('admin.imports.discard', $batch) }}">@csrf<button class="btn-ghost text-rose-700">Discard</button></form>
        </div>
    @endif
    <div class="card mt-6 overflow-x-auto"><table class="table"><thead><tr><th>Line</th><th>E-mail</th><th>Name</th><th>Member no.</th><th>Category</th><th>Period</th><th>Result</th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($batch->rows ?? [] as $r)
            @php($ok = ! $r['errors'] && ! $r['conflicts'])
            <tr class="{{ $ok ? '' : 'bg-rose-50/50' }}"><td>{{ $r['line'] }}</td><td>{{ $r['data']['email'] ?? '' }}</td><td>{{ ($r['data']['first_name'] ?? '').' '.($r['data']['last_name'] ?? '') }}</td><td class="font-mono text-xs">{{ $r['data']['member_no'] ?? '' }}</td><td>{{ $r['data']['category'] ?? '' }}</td>
                <td class="text-xs">{{ $r['data']['period_start'] ?? '' }} – {{ $r['data']['period_end'] ?? '' }}</td>
                <td class="text-xs">@if ($ok)<span class="text-emerald-700">OK ({{ $r['action'] }})</span>@else<ul class="list-disc pl-4 text-rose-800">@foreach (array_merge($r['errors'], $r['conflicts']) as $e)<li>{{ $e }}</li>@endforeach</ul>@endif</td></tr>
        @endforeach
    </tbody></table></div>
</x-layouts.admin>
