<x-layouts.public title="News & announcements">
    <x-page-header title="News & announcements" subtitle="Updates from the society." />
    <div class="container-page py-10">
        <nav aria-label="Filter news" class="flex flex-wrap gap-2">
            <a href="{{ route('news.index') }}" class="btn-sm {{ ! $type ? 'btn-primary' : 'btn-secondary' }}">All</a>
            @foreach (\App\Models\Post::TYPES as $k => $v)
                <a href="{{ route('news.index', ['type' => $k]) }}" class="btn-sm {{ $type === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $v }}</a>
            @endforeach
        </nav>
        @if ($posts->isEmpty())
            <x-empty class="mt-8" title="No articles yet" />
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)@include('public.partials.post-card', ['post' => $post])@endforeach
            </div>
            <div class="mt-8">{{ $posts->links() }}</div>
        @endif
    </div>
</x-layouts.public>
