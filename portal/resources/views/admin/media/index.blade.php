<x-layouts.admin title="Media library">
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="card mb-6 grid gap-4 p-6 sm:grid-cols-2">
        @csrf
        <x-dropzone name="files[]" label="Pictures" accept="image/jpeg,image/png,image/webp" multiple :max-mb="15" help="JPG, PNG or WebP, up to 15 MB each, 20 at a time. Large photos are resized automatically" required class="sm:col-span-2" />
        <x-field name="alt_text" label="Short description of the picture(s)" help="Read aloud to people using screen readers. Leave empty to use the file name." />
        <div class="sm:col-span-2"><x-checkbox name="consent_confirmed" label="I confirm consent has been obtained for any identifiable person, and the image contains no patient information or text-only content." /></div>
        <div><button class="btn-primary">Upload pictures</button></div>
    </form>
    @if ($media->isEmpty())<x-empty title="No images yet" />@else
    <ul class="grid gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
        @foreach ($media as $m)
            <li class="card overflow-hidden"><img src="{{ $m->url() }}" alt="{{ $m->alt_text }}" class="aspect-square w-full object-cover" loading="lazy">
                <div class="p-3 text-xs"><p class="truncate font-medium">{{ $m->original_name }}</p><p class="truncate text-slate-500">{{ $m->alt_text }}</p>
                    @can('content.publish')<form method="POST" action="{{ route('admin.media.destroy', $m) }}" data-confirm="Delete this image?" class="mt-2">@csrf @method('DELETE')<button class="link text-rose-700">Delete</button></form>@endcan</div></li>
        @endforeach
    </ul><div class="mt-4">{{ $media->links() }}</div>@endif
</x-layouts.admin>
