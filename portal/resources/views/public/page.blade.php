<x-layouts.public :title="$page->title" :description="$page->meta_description ?? $page->excerpt">
    <x-page-header :title="$page->title" :subtitle="$page->excerpt" :eyebrow="\App\Models\Page::SECTIONS[$page->section] ?? null" />
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_260px]">
        <article class="min-w-0">
            <div class="prose-content text-lg">{!! render_markdown($page->body) !!}</div>
            @foreach ($page->sections ?? [] as $block)
                <section class="mt-10">
                    @if (! empty($block['heading']))<h2 class="text-2xl font-bold text-slate-900">{{ $block['heading'] }}</h2>@endif
                    <div class="prose-content">{!! render_markdown($block['body'] ?? '') !!}</div>
                </section>
            @endforeach
            <p class="mt-10 text-xs text-slate-400">Last updated {{ local_date($page->updated_at) }}</p>
        </article>
        @if ($siblings->count() > 1)
            <aside>
                <nav aria-label="In this section" class="card sticky top-24 p-4">
                    <p class="px-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">In this section</p>
                    <ul class="mt-2 space-y-0.5">
                        @foreach ($siblings as $s)
                            <li><a href="{{ route('page', $s->slug) }}" @if($s->id === $page->id) aria-current="page" @endif class="block rounded-lg px-2 py-1.5 text-sm {{ $s->id === $page->id ? 'bg-brand-50 font-semibold text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">{{ $s->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </aside>
        @endif
    </div>
</x-layouts.public>
