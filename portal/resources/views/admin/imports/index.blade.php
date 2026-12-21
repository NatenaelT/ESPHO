<x-layouts.admin title="Import member register">
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <h2 class="font-semibold text-slate-900">1. Prepare your CSV</h2>
            <p class="mt-1 text-sm text-slate-600">Use the template. Required columns: email, first_name, last_name, category (category slug). Optional: {{ implode(', ', array_diff($columns, ['email', 'first_name', 'last_name', 'category'])) }}.</p>
            <a href="{{ route('admin.imports.template') }}" class="btn-secondary mt-4">Download template</a>
            <p class="mt-4 text-xs text-slate-500">Rows are deduplicated by member number and e-mail. Conflicts are flagged and skipped. Historical periods are imported; no invoices or payments are created.</p>
        </section>
        <form method="POST" action="{{ route('admin.imports.upload') }}" enctype="multipart/form-data" class="card space-y-4 p-6">
            @csrf
            <h2 class="font-semibold text-slate-900">2. Upload for preview</h2>
            <x-dropzone name="file" label="CSV file" accept=".csv,text/csv" help="A .csv file exported from Excel or Google Sheets" required />
            <button class="btn-primary">Preview import</button>
        </form>
    </div>
    <h2 class="mt-8 font-semibold text-slate-900">Batches</h2>
    @if ($batches->isEmpty())<x-empty class="mt-3" title="No imports yet" />@else
    <div class="card mt-3 overflow-x-auto"><table class="table"><thead><tr><th>File</th><th>Status</th><th>Rows</th><th>Valid</th><th>Conflicts</th><th>Imported</th><th>By</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($batches as $b)<tr><td>{{ $b->original_name }}</td><td>{!! status_badge($b->status) !!}</td><td>{{ $b->row_count }}</td><td>{{ $b->valid_count }}</td><td>{{ $b->conflict_count }}</td><td>{{ $b->imported_count }}</td><td>{{ $b->uploader->name }}</td><td><a class="btn-secondary btn-sm" href="{{ route('admin.imports.show', $b) }}">Open</a></td></tr>@endforeach
    </tbody></table></div>@endif
</x-layouts.admin>
