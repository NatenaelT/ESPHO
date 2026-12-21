<x-layouts.admin title="Partners">
    <p class="mb-4 text-sm text-slate-600">Only list partners with an approved agreement. A publisher must approve each partner before it appears on the website.</p>
    <div class="space-y-4">
        @forelse ($partners as $p)
            <form method="POST" action="{{ route('admin.partners.update', $p) }}" class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_200px_100px_auto] lg:items-end">
                @csrf @method('PUT')
                <x-field name="name" label="Name" :value="$p->name" required /><x-field name="website" type="url" label="Website" :value="$p->website" />
                <x-select name="logo_media_id" label="Logo" :options="$media->pluck('original_name', 'id')->all()" :value="$p->logo_media_id" placeholder="None" />
                <x-field name="sort_order" type="number" label="Order" :value="$p->sort_order" />
                <div class="lg:col-span-5"><x-field name="description" type="textarea" label="Description" rows="2" :value="$p->description" /></div>
                @can('content.publish')<div class="flex flex-wrap items-center gap-4 lg:col-span-5"><x-checkbox name="is_approved" label="Approved for public display" :checked="$p->is_approved" /><button class="btn-primary btn-sm">Save</button><button form="del-{{ $p->id }}" class="btn-ghost btn-sm text-rose-700">Remove</button></div>
                @else<p class="text-xs text-slate-500 lg:col-span-5">{{ $p->is_approved ? 'Approved' : 'Awaiting publisher approval' }}</p>@endcan
            </form>
            <form id="del-{{ $p->id }}" method="POST" action="{{ route('admin.partners.destroy', $p) }}" class="hidden" data-confirm="Remove this partner?">@csrf @method('DELETE')</form>
        @empty<x-empty title="No partners yet" />@endforelse
    </div>
    <form method="POST" action="{{ route('admin.partners.store') }}" class="card mt-6 grid gap-4 p-6 sm:grid-cols-2">
        @csrf<h2 class="font-semibold text-slate-900 sm:col-span-2">Add partner</h2>
        <x-field name="name" label="Name" required /><x-field name="website" type="url" label="Website" />
        <x-select name="logo_media_id" label="Logo (from media library)" :options="$media->pluck('original_name', 'id')->all()" placeholder="None" /><x-field name="sort_order" type="number" label="Order" value="0" />
        <div class="sm:col-span-2"><x-field name="description" type="textarea" label="Description" rows="2" /></div>
        <div><button class="btn-primary">Add partner</button></div>
    </form>
</x-layouts.admin>
