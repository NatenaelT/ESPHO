<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Services\AuditLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Help centre / user manual pages. */
class HelpArticleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.help.index', ['articles' => HelpArticle::query()
            ->when($q, fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->when($request->query('category'), fn ($w, $c) => $w->where('category', $c))
            ->orderBy('category')->orderBy('sort_order')->paginate(40)->withQueryString()]);
    }

    public function create()
    {
        return view('admin.help.form', ['article' => new HelpArticle(['audience' => 'everyone', 'is_published' => true, 'category' => 'getting-started'])]);
    }

    public function edit(HelpArticle $article)
    {
        return view('admin.help.form', ['article' => $article]);
    }

    private function data(Request $request, ?HelpArticle $article = null): array
    {
        $request->merge(['is_published' => $request->boolean('is_published'), 'sort_order' => (int) $request->input('sort_order', 0)]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'alpha_dash', 'max:150', Rule::unique('help_articles', 'slug')->ignore($article?->id)],
            'category' => ['required', Rule::in(array_keys(HelpArticle::CATEGORIES))],
            'audience' => ['required', Rule::in(array_keys(HelpArticle::AUDIENCES))],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:100000'],
            'sort_order' => ['integer', 'min:0', 'max:999'],
            'is_published' => ['boolean'],
        ]);
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        if (HelpArticle::where('slug', $data['slug'])->where('id', '!=', $article?->id ?? 0)->exists()) {
            $data['slug'] .= '-'.Str::lower(Str::random(4));
        }
        if (is_rich_html($data['body'] ?? null)) {
            $data['body'] = HtmlSanitizer::clean($data['body']);
        }

        return $data;
    }

    public function store(Request $request)
    {
        $a = HelpArticle::create($this->data($request));
        AuditLogger::record('help.created', $a, ['title' => $a->title]);

        return redirect()->route('admin.help.edit', $a)->with('success', 'Help page created.');
    }

    public function update(Request $request, HelpArticle $article)
    {
        $article->fill($this->data($request, $article));
        $diff = AuditLogger::diff($article);
        unset($diff['body']);
        $article->save();
        AuditLogger::record('help.updated', $article, $diff);

        return back()->with('success', 'Help page saved.');
    }

    public function destroy(HelpArticle $article)
    {
        AuditLogger::record('help.deleted', $article, ['title' => $article->title]);
        $article->delete();

        return redirect()->route('admin.help.index')->with('success', 'Help page deleted.');
    }
}
