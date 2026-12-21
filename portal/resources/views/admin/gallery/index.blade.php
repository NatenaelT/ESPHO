<x-layouts.admin title="Gallery & Facebook">
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="card space-y-4 p-5">
            @csrf
            <h2 class="flex items-center gap-2 font-bold"><x-icon name="images" class="h-5 w-5 text-brand-700" />Add photos</h2>
            <x-dropzone name="files[]" label="Photos" accept="image/*" multiple :max-mb="15" help="Up to 30 photos at once, 15 MB each. They are resized automatically." />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="category" label="Album" :options="\App\Models\GalleryItem::CATEGORIES" value="moments" />
                <x-field name="title" label="Title (optional)" />
            </div>
            <p class="text-xs text-slate-500">Only add photos of children with the family's consent.</p>
            <button class="btn-primary"><x-icon name="upload" class="h-4 w-4" />Upload</button>
        </form>
        <div class="card space-y-3 p-5">
            <h2 class="flex items-center gap-2 font-bold"><x-icon name="refresh-cw" class="h-5 w-5 text-brand-700" />Import from Facebook</h2>
            <p class="text-sm text-slate-600">Brings the society's Facebook page posts into News, with their photos. Runs every hour automatically once connected; each post is imported once.</p>
            @if ($facebookReady)
                @can('content.publish')
                    <form method="POST" action="{{ route('admin.social.facebook-import') }}">@csrf<button class="btn-secondary"><x-icon name="download" class="h-4 w-4" />Import new posts now</button></form>
                @endcan
            @else
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Not connected yet. A system administrator adds FACEBOOK_PAGE_ID and FACEBOOK_PAGE_TOKEN (a page access token with the pages_read_engagement permission) to the server settings.</p>
            @endif
        </div>
    </div>
    <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
        @foreach ($items as $g)
            <li class="card overflow-hidden {{ $g->is_visible ? '' : 'opacity-60' }}" x-data="{ e: false }">
                <img src="{{ $g->media->url() }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                <div class="p-2 text-xs"><p class="truncate font-semibold">{{ $g->title }}</p><p class="text-slate-500">{{ \App\Models\GalleryItem::CATEGORIES[$g->category] ?? $g->category }}</p>
                    <button type="button" class="link mt-1" @click="e = !e" data-no-loading>Edit</button></div>
                <form x-show="e" x-cloak method="POST" action="{{ route('admin.gallery.update', $g) }}" class="space-y-2 border-t border-slate-100 p-2">
                    @csrf @method('PUT')
                    <input name="title" value="{{ $g->title }}" class="input text-xs" aria-label="Title">
                    <input name="caption" value="{{ $g->caption }}" class="input text-xs" aria-label="Caption" placeholder="Caption">
                    <select name="category" class="input text-xs" aria-label="Album">@foreach (\App\Models\GalleryItem::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($g->category === $k)>{{ $l }}</option>@endforeach</select>
                    <input name="sort_order" type="number" value="{{ $g->sort_order }}" class="input text-xs" aria-label="Order">
                    <label class="flex items-center gap-1"><input type="hidden" name="is_visible" value="0"><input type="checkbox" name="is_visible" value="1" @checked($g->is_visible)> Visible</label>
                    <button class="btn-primary btn-sm w-full">Save</button>
                </form>
                @can('content.publish')<form x-show="e" x-cloak method="POST" action="{{ route('admin.gallery.destroy', $g) }}" class="px-2 pb-2" data-confirm="Remove this photo from the gallery?">@csrf @method('DELETE')<button class="btn-ghost btn-sm w-full text-rose-700">Remove</button></form>@endcan
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
