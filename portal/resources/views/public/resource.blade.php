<x-layouts.public :title="$resource->title" :description="$resource->meta_description ?? $resource->summary">
    <x-page-header :title="$resource->title" :subtitle="$resource->summary" :eyebrow="\App\Models\Resource::TYPES[$resource->type] ?? 'Resource'" />
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_320px]">
        <div class="prose-content">{!! $canAccess ? render_markdown($resource->body) : '' !!}
            @unless ($canAccess)<div class="not-prose rounded-xl border border-amber-200 bg-amber-50 p-6"><h2 class="!mt-0 text-lg font-semibold text-amber-900">Available to active members</h2>
                <p class="text-amber-900">Sign in with an active membership to read and download this resource.</p>
                <div class="mt-3 flex gap-3"><a href="{{ route('login') }}" class="btn-primary">Sign in</a><a href="{{ route('membership') }}" class="btn-secondary">Become a member</a></div></div>@endunless
        </div>
        <aside class="card h-fit space-y-4 p-6 text-sm">
            @if ($resource->authors)<div><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Authors</p><p class="mt-1">{{ $resource->authors }}</p></div>@endif
            @if ($resource->year)<div><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Year</p><p class="mt-1">{{ $resource->year }}</p></div>@endif
            @if ($resource->tags)<div><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Tags</p><p class="mt-1">{{ $resource->tags }}</p></div>@endif
            @if ($downloadUrl)
                <a href="{{ $downloadUrl }}" class="btn-primary w-full">Download {{ strtoupper(pathinfo($resource->file_name, PATHINFO_EXTENSION)) }}@if ($resource->file_size) ({{ number_format($resource->file_size / 1048576, 1) }} MB)@endif</a>
                <p class="text-xs text-slate-500">Download links expire after 15 minutes.</p>
            @endif
            @if ($canAccess && $resource->external_url)<a href="{{ $resource->external_url }}" class="btn-secondary w-full" rel="noopener" target="_blank">Open external link<span class="sr-only"> (opens in new tab)</span></a>@endif
        </aside>
    </div>
</x-layouts.public>
