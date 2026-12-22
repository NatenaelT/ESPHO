<x-layouts.admin :title="$item->title">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.content.index', $meta['type']) }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-left" class="h-4 w-4" />{{ $meta['label'] }}</a>
        <div class="flex flex-wrap gap-2">
            @if ($item->status === 'published')<a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="external-link" class="h-4 w-4" />Open on the site</a>@endif
            <a href="{{ route('admin.content.edit', [$meta['type'], $item->id]) }}" class="btn-primary btn-sm"><x-icon name="square-pen" class="h-4 w-4" />Edit</a>
        </div>
    </div>
    <div class="grid gap-6 xl:grid-cols-[1fr_300px]">
        <article class="card overflow-hidden">
            @if (in_array($meta['type'], ['posts', 'events']) && $item->cover)<img src="{{ $item->cover->url() }}" alt="" class="aspect-[16/9] w-full object-cover">@endif
            <div class="p-6 sm:p-8">
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">{{ $item->title }}</h1>
                @if ($item->excerpt ?? $item->summary ?? null)<p class="mt-3 text-lg text-slate-600">{{ $item->excerpt ?? $item->summary }}</p>@endif
                <div class="prose-content mt-6 text-lg">{!! render_markdown($item->body) !!}</div>
                @if ($meta['type'] === 'pages' && $item->sections)
                    @foreach ($item->sections as $block)<section class="mt-8">@if (! empty($block['heading']))<h2 class="text-2xl font-bold text-slate-900">{{ $block['heading'] }}</h2>@endif<div class="prose-content">{!! render_markdown($block['body'] ?? '') !!}</div></section>@endforeach
                @endif
            </div>
        </article>
        <aside class="space-y-4">
            <section class="card space-y-2 p-5 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Status</span>{!! status_badge($item->status) !!}</div>
                <div class="flex justify-between"><span class="text-slate-500">Visibility</span><span class="capitalize">{{ $item->visibility }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Language</span><span class="uppercase">{{ $item->locale }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Published</span><span>{{ $item->published_at ? local_date($item->published_at, 'j M Y H:i') : '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Author</span><span>{{ $item->author?->name ?? '—' }}</span></div>
                @if ($meta['type'] === 'events')
                    <div class="flex justify-between"><span class="text-slate-500">Starts</span><span>{{ local_date($item->starts_at, 'j M Y H:i') }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Registration</span><span>{{ \App\Models\Event::REGISTRATION_MODES[$item->registration_mode] ?? '—' }}</span></div>
                    @if ($item->registration_mode === 'internal')<a class="link" href="{{ route('admin.registrations.index', ['event' => $item->id]) }}">{{ $item->registrations()->count() }} registrations</a>@endif
                @endif
                <p class="pt-2 font-mono text-xs break-all text-slate-400">{{ $publicUrl }}</p>
            </section>
            <section class="card p-5 text-xs"><p class="font-semibold text-slate-700">History</p><ul class="mt-2 space-y-1 text-slate-600">@forelse ($history as $h)<li>{{ local_date($h->created_at, 'j M H:i') }} · {{ str_replace('content.', '', $h->action) }} · {{ $h->actor?->name }}</li>@empty<li>No changes recorded.</li>@endforelse</ul></section>
            @can('content.publish')<form method="POST" action="{{ route('admin.content.destroy', [$meta['type'], $item->id]) }}" data-confirm="Delete this item permanently?">@csrf @method('DELETE')<button class="btn-ghost w-full text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete</button></form>@endcan
        </aside>
    </div>
</x-layouts.admin>
