<x-layouts.admin title="Partners & sponsors">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-2xl text-sm text-slate-600">Only list partners with an approved agreement. A publisher must approve each one before it appears in the partner slider on the website.</p>
        <a href="#add" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Add partner</a>
    </div>
    @if ($partners->isEmpty())<x-empty title="No partners yet" />@else
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Logo</th><th>Name</th><th>Type</th><th>Order</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach ($partners as $p)
            <tr>
                <td><span class="flex h-12 w-20 items-center justify-center rounded-lg bg-slate-50 p-1">@if ($p->logo)<img src="{{ $p->logo->url() }}" alt="" class="max-h-10 w-auto object-contain" loading="lazy">@else<x-icon name="image" class="h-5 w-5 text-slate-300" />@endif</span></td>
                <td><a href="{{ route('admin.partners.show', $p) }}" class="font-medium hover:text-brand-700">{{ $p->name }}</a>@if ($p->website)<p class="max-w-[16rem] truncate text-xs text-slate-500">{{ $p->website }}</p>@endif</td>
                <td class="capitalize">{{ $p->kind }}</td><td>{{ $p->sort_order }}</td>
                <td>{!! status_badge($p->is_approved ? 'approved' : 'pending') !!}</td>
                <td class="whitespace-nowrap"><a class="btn-secondary btn-sm" href="{{ route('admin.partners.show', $p) }}">View &amp; edit</a>
                    @can('content.publish')<form method="POST" action="{{ route('admin.partners.destroy', $p) }}" class="inline" data-confirm="Remove {{ $p->name }}?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700" aria-label="Remove {{ $p->name }}"><x-icon name="trash-2" class="h-4 w-4" /></button></form>@endcan</td>
            </tr>
        @endforeach
    </tbody></table></div>
    @endif
    <form id="add" method="POST" action="{{ route('admin.partners.store') }}" enctype="multipart/form-data" class="card mt-6 grid scroll-mt-24 gap-4 p-6 sm:grid-cols-2">
        @csrf<h2 class="font-semibold text-slate-900 sm:col-span-2">Add partner or sponsor</h2>
        <x-field name="name" label="Name" required /><x-field name="website" type="url" label="Website" />
        <x-select name="kind" label="Type" :options="['partner' => 'Partner', 'sponsor' => 'Event sponsor']" value="partner" /><x-field name="sort_order" type="number" label="Order" value="0" />
        <x-dropzone name="logo_upload" label="Upload a logo" accept="image/jpeg,image/png,image/webp,image/gif" :max-mb="5" help="PNG with a transparent background looks best" />
        <x-select name="logo_media_id" label="…or pick one from the media library" :options="$media->pluck('original_name', 'id')->all()" placeholder="None" />
        <div class="sm:col-span-2"><x-field name="description" type="textarea" label="Description" rows="2" /></div>
        <div><button class="btn-primary">Add partner</button></div>
    </form>
</x-layouts.admin>
