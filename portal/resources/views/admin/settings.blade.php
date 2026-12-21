<x-layouts.admin title="Settings">
    <p class="mb-4 text-sm text-slate-600">Branding, legal name and contact details come from the server configuration (.env). Values here are versioned and audited.</p>
    <form method="POST" action="{{ route('admin.settings.save') }}" class="card space-y-5 p-6">
        @csrf @method('PUT')
        @foreach ($fields as $key => $f)
            <x-field :name="'settings['.str_replace('.', '_', $key).']'" :label="$f['label']" :type="$f['type'] === 'textarea' ? 'textarea' : 'text'" :value="$values[$key]" rows="4" />
        @endforeach
        <button class="btn-primary">Save settings</button>
    </form>
</x-layouts.admin>
