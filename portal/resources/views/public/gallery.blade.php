<x-layouts.public title="Gallery" description="Moments of hope and progress: the ESPHO inauguration and the creativity of our young warriors.">
    <x-page-header title="Moments of hope & progress" subtitle="A visual journey through the ESPHO inauguration and the vibrant creativity of our young warriors." eyebrow="Gallery" />
    <div class="container-page py-10">
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2" aria-label="Gallery filter">
            <a href="{{ route('gallery') }}" class="btn-sm {{ $cat ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="images" class="h-4 w-4" />All moments</a>
            @foreach (\App\Models\GalleryItem::CATEGORIES as $key => $label)
                <a href="{{ route('gallery', ['c' => $key]) }}" class="btn-sm {{ $cat === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
            @endforeach
        </nav>
        @if ($items->isEmpty())
            <x-empty class="mt-6" title="No photos yet" />
        @else
            <ul class="mt-6 columns-2 gap-4 sm:columns-3 lg:columns-4" x-data="{ src: null, cap: '' }">
                @foreach ($items as $g)
                    <li class="mb-4 break-inside-avoid">
                        <button type="button" class="group block w-full overflow-hidden rounded-2xl bg-slate-200 text-left" @click="src = '{{ $g->media->url() }}'; cap = @js($g->caption ?: $g->title); $refs.lb.showModal()" data-no-loading>
                            <img src="{{ $g->media->url() }}" alt="{{ $g->caption ?: $g->title }}" loading="lazy" decoding="async" class="w-full transition group-hover:scale-[1.03]">
                        </button>
                        <p class="mt-1.5 text-xs font-semibold text-slate-700">{{ $g->title }}</p>
                    </li>
                @endforeach
                <dialog x-ref="lb" class="m-auto max-w-[min(64rem,calc(100%-1rem))] rounded-2xl bg-black p-0 backdrop:bg-black/80" @click="$refs.lb.close()">
                    <img :src="src" :alt="cap" class="max-h-[85vh] w-auto">
                    <p class="p-3 text-center text-sm text-white" x-text="cap"></p>
                </dialog>
            </ul>
        @endif
    </div>
</x-layouts.public>
