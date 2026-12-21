<article class="card flex flex-col overflow-hidden">
    @if ($post->cover)
        <img src="{{ $post->cover->url() }}" alt="{{ $post->cover->alt_text }}" class="aspect-[16/9] w-full object-cover" loading="lazy">
    @else
        <div class="aspect-[16/9] w-full bg-gradient-to-br from-brand-100 to-leaf-100" aria-hidden="true"></div>
    @endif
    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center gap-2 text-xs">
            <span class="font-semibold tracking-wide text-leaf-700 uppercase">{{ \App\Models\Post::TYPES[$post->type] ?? $post->type }}</span>
            <span class="text-slate-400">·</span>
            <time datetime="{{ $post->published_at?->toIso8601String() }}" class="text-slate-500">{{ local_date($post->published_at) }}</time>
            @if ($post->visibility === 'members')<span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Members</span>@endif
        </div>
        <h3 class="mt-2 text-lg font-bold text-slate-900"><a href="{{ route('news.show', $post->slug) }}" class="hover:text-brand-700">{{ $post->title }}</a></h3>
        @if ($post->excerpt)<p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $post->excerpt }}</p>@endif
        <a href="{{ route('news.show', $post->slug) }}" class="link mt-auto pt-4 text-sm" aria-label="Read {{ $post->title }}">Read more →</a>
    </div>
</article>
