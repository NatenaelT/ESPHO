<x-layouts.admin :title="$partner->name">
    <a href="{{ route('admin.partners.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />All partners</a>
    <div class="mt-3 grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside class="space-y-4">
            <div class="card flex flex-col items-center p-6 text-center">
                <span class="flex h-24 w-full items-center justify-center">@include('public.partials.partner-logo', ['p' => $partner])</span>
                <p class="mt-3 font-semibold text-slate-900">{{ $partner->name }}</p>
                @if ($partner->description)<p class="mt-1 text-sm text-slate-600">{{ $partner->description }}</p>@endif
                @if ($partner->website)<a href="{{ $partner->website }}" target="_blank" rel="noopener" class="link mt-2 text-sm">Website</a>@endif
                <p class="mt-3">{!! status_badge($partner->is_approved ? 'approved' : 'pending') !!}</p>
            </div>
            <p class="text-xs text-slate-500">Preview of the card in the partner slider.</p>
        </aside>
        <form method="POST" action="{{ route('admin.partners.update', $partner) }}" enctype="multipart/form-data" class="card grid gap-4 p-6 sm:grid-cols-2">
            @csrf @method('PUT')
            <x-field name="name" label="Name" :value="$partner->name" required /><x-field name="website" type="url" label="Website" :value="$partner->website" />
            <x-select name="kind" label="Type" :options="['partner' => 'Partner', 'sponsor' => 'Event sponsor']" :value="$partner->kind" /><x-field name="sort_order" type="number" label="Order" :value="$partner->sort_order" />
            <x-dropzone name="logo_upload" label="Replace the logo" accept="image/jpeg,image/png,image/webp,image/gif" :max-mb="5" />
            <x-select name="logo_media_id" label="…or pick one from the media library" :options="$media->pluck('original_name', 'id')->all()" :value="$partner->logo_media_id" placeholder="None" />
            <div class="sm:col-span-2"><x-field name="description" type="textarea" label="Description" rows="3" :value="$partner->description" /></div>
            @can('content.publish')
                <div class="sm:col-span-2"><x-checkbox name="is_approved" label="Approved for public display" :checked="$partner->is_approved" /></div>
                <div class="flex flex-wrap gap-2 sm:col-span-2"><button class="btn-primary">Save</button><button form="del" class="btn-ghost text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Remove partner</button></div>
            @else
                <p class="text-sm text-slate-500 sm:col-span-2">Only a publisher can change or approve partners.</p>
            @endcan
        </form>
        <form id="del" method="POST" action="{{ route('admin.partners.destroy', $partner) }}" class="hidden" data-confirm="Remove this partner?">@csrf @method('DELETE')</form>
    </div>
</x-layouts.admin>
