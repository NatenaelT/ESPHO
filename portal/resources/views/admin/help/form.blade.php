<x-layouts.admin :title="$article->exists ? 'Edit help page' : 'New help page'">
    <form method="POST" action="{{ $article->exists ? route('admin.help.update', $article) : route('admin.help.store') }}" class="grid gap-6 xl:grid-cols-3">
        @csrf @if ($article->exists) @method('PUT') @endif
        <section class="card space-y-4 p-6 xl:col-span-2">
            <x-field name="title" label="Title (write it as the question people ask)" :value="$article->title" required />
            <x-field name="summary" type="textarea" rows="2" label="One-sentence answer" :value="$article->summary" help="Shown in search results and at the top of the page." />
            <x-rich-editor name="body" label="Step-by-step guide" rows="18" :value="$article->body" help="Use numbered lists for steps and keep sentences short. Busy readers skim." />
        </section>
        <aside class="space-y-6">
            <section class="card space-y-4 p-6">
                <x-select name="category" label="Topic" :options="collect(\App\Models\HelpArticle::CATEGORIES)->map(fn ($c) => $c[0])->all()" :value="$article->category" />
                <x-select name="audience" label="Who can read it" :options="\App\Models\HelpArticle::AUDIENCES" :value="$article->audience" />
                <x-field name="slug" label="Web address" :value="$article->slug" help="Leave blank to make one from the title." />
                <x-field name="sort_order" type="number" label="Order in topic" :value="$article->sort_order ?? 0" />
                <x-checkbox name="is_published" label="Published" :checked="$article->is_published" />
                <button class="btn-primary w-full">Save</button>
                @if ($article->exists)<a class="btn-secondary w-full" href="{{ route('help.show', $article->slug) }}" target="_blank" rel="noopener"><x-icon name="eye" class="h-4 w-4" />View page</a>@endif
            </section>
            @if ($article->exists)
                <p class="text-xs text-slate-500">Read {{ $article->views }} times · {{ $article->helpful_yes }} found it helpful, {{ $article->helpful_no }} did not.</p>
            @endif
        </aside>
    </form>
    @if ($article->exists)
        <form method="POST" action="{{ route('admin.help.destroy', $article) }}" data-confirm="Delete this help page?" class="mt-6">@csrf @method('DELETE')<button class="btn-ghost text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete help page</button></form>
    @endif
</x-layouts.admin>
