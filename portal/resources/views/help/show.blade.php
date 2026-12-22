<x-layouts.public :title="$article->title" :description="$article->summary">
    <div class="container-page py-8 lg:py-12">
        <nav aria-label="Breadcrumb" class="text-sm text-slate-500"><a class="link" href="{{ route('help.index') }}">Help centre</a> <span aria-hidden="true">/</span> <a class="link" href="{{ route('help.index') }}#{{ $article->category }}">{{ $article->categoryLabel() }}</a></nav>
        <div class="mt-4 grid gap-10 lg:grid-cols-[1fr_300px]">
            <article class="card p-6 sm:p-8">
                <p class="flex items-center gap-2 text-sm font-semibold text-brand-700"><x-icon :name="$article->categoryIcon()" class="h-4 w-4" />{{ $article->categoryLabel() }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $article->title }}</h1>
                @if ($article->summary)<p class="mt-3 text-lg text-slate-600">{{ $article->summary }}</p>@endif
                <div class="prose-content mt-6 text-[17px]">{!! render_markdown($article->body) !!}</div>
                <div class="mt-10 rounded-xl bg-slate-50 p-5">
                    @if ($voted)
                        <p class="text-sm text-slate-600">Thanks for your feedback.</p>
                    @else
                        <form method="POST" action="{{ route('help.feedback', $article->slug) }}" class="flex flex-wrap items-center gap-3">@csrf
                            <span class="font-semibold text-slate-900">Did this answer your question?</span>
                            <button name="helpful" value="yes" class="btn-secondary btn-sm"><x-icon name="thumbs-up" class="h-4 w-4" />Yes</button>
                            <button name="helpful" value="no" class="btn-secondary btn-sm"><x-icon name="thumbs-down" class="h-4 w-4" />No</button>
                        </form>
                    @endif
                </div>
                <p class="mt-4 text-xs text-slate-400">Last updated {{ local_date($article->updated_at) }}</p>
            </article>
            <aside class="space-y-6">
                <div class="card p-6"><h2 class="font-bold text-slate-900">Need a person?</h2><p class="mt-2 text-sm text-slate-600">Our team replies within two working days.</p><a href="{{ route('help.ticket', ['topic' => array_key_exists($article->category, \App\Models\ContactMessage::TOPICS) ? $article->category : 'other']) }}" class="btn-primary mt-4 w-full">Contact support</a></div>
                @if ($related->isNotEmpty())
                    <div class="card p-6"><h2 class="font-bold text-slate-900">Related guides</h2><ul class="mt-3 space-y-2 text-sm">@foreach ($related as $r)<li><a class="link" href="{{ route('help.show', $r->slug) }}">{{ $r->title }}</a></li>@endforeach</ul></div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.public>
