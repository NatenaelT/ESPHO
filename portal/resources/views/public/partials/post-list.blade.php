{{-- News in the chosen layout: cards, list or magazine. Expects $posts and $layout. --}}
@if ($layout === 'list')
    <ul class="divide-y divide-slate-200 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200">
        @foreach ($posts as $post)
            <li><a href="{{ route('news.show', $post->slug) }}" class="flex gap-4 p-4 hover:bg-slate-50">
                @if ($post->cover)<img src="{{ $post->cover->url() }}" alt="" loading="lazy" decoding="async" class="h-20 w-28 flex-none rounded-lg object-cover">@endif
                <span class="min-w-0"><span class="text-xs font-semibold tracking-wide text-leaf-700 uppercase">{{ \App\Models\Post::TYPES[$post->type] ?? $post->type }} · {{ local_date($post->published_at) }}</span>
                    <span class="mt-0.5 block font-bold text-slate-900">{{ $post->title }}</span>
                    @if ($post->excerpt)<span class="mt-1 line-clamp-2 block text-sm text-slate-600">{{ $post->excerpt }}</span>@endif</span>
            </a></li>
        @endforeach
    </ul>
@elseif ($layout === 'magazine' && $posts->count() > 1)
    @php($lead = $posts->first())
    <div class="grid gap-5 lg:grid-cols-[1.4fr_1fr]">
        <a href="{{ route('news.show', $lead->slug) }}" class="card group block overflow-hidden">
            @if ($lead->cover)<img src="{{ $lead->cover->url() }}" alt="{{ $lead->cover->alt_text }}" loading="lazy" decoding="async" class="aspect-[16/9] w-full object-cover">@else<div class="aspect-[16/9] bg-gradient-to-br from-brand-100 to-leaf-100"></div>@endif
            <div class="p-5"><p class="text-xs font-semibold tracking-wide text-leaf-700 uppercase">{{ \App\Models\Post::TYPES[$lead->type] ?? $lead->type }} · {{ local_date($lead->published_at) }}</p>
                <h3 class="mt-1 text-2xl font-bold text-slate-900 group-hover:text-brand-700">{{ $lead->title }}</h3>
                @if ($lead->excerpt)<p class="mt-2 text-slate-600">{{ $lead->excerpt }}</p>@endif</div>
        </a>
        <ul class="space-y-3">
            @foreach ($posts->skip(1) as $post)
                <li><a href="{{ route('news.show', $post->slug) }}" class="card flex gap-3 p-3 hover:border-brand-300">
                    @if ($post->cover)<img src="{{ $post->cover->url() }}" alt="" loading="lazy" decoding="async" class="h-16 w-20 flex-none rounded-lg object-cover">@endif
                    <span class="min-w-0"><span class="text-xs text-slate-500">{{ local_date($post->published_at) }}</span><span class="line-clamp-2 block font-semibold text-slate-900">{{ $post->title }}</span></span>
                </a></li>
            @endforeach
        </ul>
    </div>
@else
    <div class="grid gap-5 sm:grid-cols-2 {{ $cols ?? 'xl:grid-cols-3' }}">
        @foreach ($posts as $post)@include('public.partials.post-card', ['post' => $post])@endforeach
    </div>
@endif
