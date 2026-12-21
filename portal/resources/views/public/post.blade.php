<x-layouts.public :title="$post->title" :description="$post->meta_description ?? $post->excerpt" :image="$post->cover?->url()" og-type="article">
    <article>
        <x-page-header :title="$post->title" :subtitle="$post->excerpt" :eyebrow="(\App\Models\Post::TYPES[$post->type] ?? 'News').' · '.local_date($post->published_at)" />
        <div class="container-page max-w-3xl py-12">
            @if ($post->cover)<img src="{{ $post->cover->url() }}" alt="{{ $post->cover->alt_text }}" class="mb-8 w-full rounded-2xl">@endif
            <div class="prose-content text-lg">{!! render_markdown($post->body) !!}</div>
            @if ($post->visibility === 'public')<x-share-bar :url="route('news.show', $post->slug)" :title="$post->title" />@endif
        </div>
    </article>
    @if ($related->isNotEmpty())
        <section class="container-page pb-8">
            <h2 class="text-xl font-bold text-slate-900">More news</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">@foreach ($related as $p)@include('public.partials.post-card', ['post' => $p])@endforeach</div>
        </section>
    @endif
</x-layouts.public>
