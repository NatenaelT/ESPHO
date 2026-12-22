<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Services\AuditLogger;
use App\Services\PrivateFiles;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * One CMS controller for pages, news/announcements, events and resources.
 * Editors draft and submit for review; publishers publish, schedule and unpublish.
 */
class ContentController extends Controller
{
    public const TYPES = [
        'pages' => ['model' => Page::class, 'label' => 'Pages', 'singular' => 'page'],
        'posts' => ['model' => Post::class, 'label' => 'News & announcements', 'singular' => 'post'],
        'events' => ['model' => Event::class, 'label' => 'Events', 'singular' => 'event'],
        'resources' => ['model' => Resource::class, 'label' => 'Resources', 'singular' => 'resource'],
    ];

    private function meta(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type] + ['type' => $type];
    }

    private function find(string $type, int $id): Model
    {
        return $this->meta($type)['model']::findOrFail($id);
    }

    public function index(Request $request, string $type)
    {
        $meta = $this->meta($type);
        $q = trim((string) $request->query('q'));
        $items = $meta['model']::query()->with('author')
            ->when($request->query('status'), fn ($w, $s) => $w->where('status', $s))
            ->when($q, fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('admin.content.index', compact('meta', 'items'));
    }

    public function create(string $type)
    {
        $meta = $this->meta($type);
        $item = new $meta['model'](['locale' => 'en', 'visibility' => 'public', 'status' => 'draft']);

        return view('admin.content.form', ['meta' => $meta, 'item' => $item, 'media' => Media::where('mime', 'like', 'image/%')->latest()->take(50)->get()]);
    }

    /** Read-only view of an item exactly as visitors will see it, with its details and history. */
    public function show(string $type, int $id)
    {
        $meta = $this->meta($type);
        $item = $this->find($type, $id);

        return view('admin.content.show', [
            'meta' => $meta, 'item' => $item,
            'history' => AuditLog::with('actor')->where('entity_type', class_basename($item))->where('entity_id', $item->id)->latest('created_at')->take(15)->get(),
            'publicUrl' => match ($type) {
                'pages' => route('page', $item->slug), 'posts' => route('news.show', $item->slug),
                'events' => route('events.show', $item->slug), 'resources' => route('resources.show', $item->slug),
            },
        ]);
    }

    public function edit(string $type, int $id)
    {
        $meta = $this->meta($type);
        $item = $this->find($type, $id);

        return view('admin.content.form', [
            'meta' => $meta, 'item' => $item,
            'media' => Media::where('mime', 'like', 'image/%')->latest()->take(50)->get(),
            'history' => AuditLog::with('actor')->where('entity_type', class_basename($item))->where('entity_id', $item->id)->latest('created_at')->take(15)->get(),
        ]);
    }

    private function rules(string $type, ?Model $item): array
    {
        $base = [
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'alpha_dash', 'max:150'],
            'locale' => ['required', Rule::in(array_keys(config('society.locales')))],
            'visibility' => ['required', 'in:public,members'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:100000'],
            'published_at' => ['nullable', 'date'],
            'unpublish_at' => ['nullable', 'date', 'after:published_at'],
        ];

        return $base + match ($type) {
            'pages' => ['section' => ['required', Rule::in(array_keys(Page::SECTIONS))], 'excerpt' => ['nullable', 'string', 'max:500'], 'show_in_nav' => ['boolean'], 'nav_order' => ['integer', 'min:0', 'max:999'],
                'sections' => ['nullable', 'array', 'max:12'], 'sections.*.heading' => ['nullable', 'string', 'max:190'], 'sections.*.body' => ['nullable', 'string', 'max:20000']],
            'posts' => ['type' => ['required', Rule::in(array_keys(Post::TYPES))], 'excerpt' => ['nullable', 'string', 'max:500'], 'cover_media_id' => ['nullable', 'exists:media,id'], 'cover_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360']],
            'events' => ['type' => ['required', Rule::in(array_keys(Event::TYPES))], 'summary' => ['nullable', 'string', 'max:500'], 'starts_at' => ['required', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
                'location' => ['nullable', 'string', 'max:190'], 'is_online' => ['boolean'], 'registration_url' => ['nullable', 'url:https,http', 'max:500'], 'registration_mode' => ['nullable', Rule::in(array_keys(Event::REGISTRATION_MODES))], 'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'], 'registration_closes_at' => ['nullable', 'date'], 'cover_media_id' => ['nullable', 'exists:media,id'], 'cover_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360']],
            'resources' => ['type' => ['required', Rule::in(array_keys(Resource::TYPES))], 'summary' => ['nullable', 'string', 'max:1000'], 'authors' => ['nullable', 'string', 'max:190'],
                'year' => ['nullable', 'integer', 'min:1950', 'max:2100'], 'external_url' => ['nullable', 'url:https,http', 'max:500'], 'tags' => ['nullable', 'string', 'max:190'],
                'file' => ['nullable', 'file', 'max:20480', 'mimes:'.implode(',', config('society.uploads.resource_mimes'))]],
        };
    }

    private function fillFromRequest(Request $request, string $type, Model $item): void
    {
        foreach (['show_in_nav', 'is_online'] as $b) {
            if ($request->has($b) || in_array($type, ['pages', 'events'], true)) {
                $request->merge([$b => $request->boolean($b)]);
            }
        }
        $tz = config('society.timezone');
        $data = $request->validate($this->rules($type, $item));
        foreach (['published_at', 'unpublish_at', 'starts_at', 'ends_at', 'registration_closes_at'] as $dt) {
            if (array_key_exists($dt, $data)) {
                $data[$dt] = $data[$dt] ? Carbon::parse($data[$dt], $tz)->utc() : null;
            }
        }
        if ($type === 'pages') {
            $data['sections'] = collect($data['sections'] ?? [])->filter(fn ($s) => filled($s['heading'] ?? null) || filled($s['body'] ?? null))->values()->all();
        }
        if ($type === 'events') {
            $data['registration_mode'] = ($data['registration_mode'] ?? null) ?: 'external';
        }
        if (is_rich_html($data['body'] ?? null)) {
            $data['body'] = HtmlSanitizer::clean($data['body']);
        }
        $file = $data['file'] ?? null;
        $cover = $data['cover_upload'] ?? null;
        unset($data['file'], $data['cover_upload']);
        if ($cover) {
            $data['cover_media_id'] = MediaController::storeImage($cover, $data['title'], $request->user()->id)->id;
        }

        $item->fill($data);
        $item->slug = $item->uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $data['locale'], $item->id);

        if ($file) {
            $stored = PrivateFiles::store($file, 'resources');
            abort_if($stored['scan_state'] === 'infected', 422, 'File rejected by security scan.');
            PrivateFiles::delete($item->file_key);
            $item->fill(['file_key' => $stored['file_key'], 'file_name' => $stored['original_name'], 'file_mime' => $stored['mime'], 'file_size' => $stored['size_bytes']]);
        }
    }

    public function store(Request $request, string $type)
    {
        $meta = $this->meta($type);
        $item = new $meta['model'];
        $this->fillFromRequest($request, $type, $item);
        $item->status = 'draft';
        $item->author_id = $request->user()->id;
        $item->save();
        AuditLogger::record('content.created', $item, ['title' => $item->title]);

        return $this->afterSave($request, $type, $item);
    }

    public function update(Request $request, string $type, int $id)
    {
        $item = $this->find($type, $id);
        if (in_array($item->status, ['published'], true) && Gate::denies('content.publish')) {
            return back()->withErrors(['title' => 'Published content can only be changed by a publisher. Ask a publisher to unpublish it first.']);
        }
        $this->fillFromRequest($request, $type, $item);
        $diff = AuditLogger::diff($item);
        unset($diff['body']);
        $item->save();
        AuditLogger::record('content.updated', $item, $diff + ($item->wasChanged('body') ? ['body' => '[changed]'] : []));

        return $this->afterSave($request, $type, $item);
    }

    private function afterSave(Request $request, string $type, Model $item)
    {
        Cache::forget('nav:pages');
        if ($action = $request->input('workflow')) {
            return $this->workflow($request->merge(['action' => $action]), $type, $item->id);
        }

        return redirect()->route('admin.content.edit', [$type, $item->id])->with('success', 'Saved.');
    }

    public function workflow(Request $request, string $type, int $id)
    {
        $item = $this->find($type, $id);
        $action = $request->validate(['action' => ['required', 'in:submit,publish,unpublish,draft']])['action'];

        if (in_array($action, ['publish', 'unpublish'], true)) {
            Gate::authorize('content.publish');
        }
        if ($action === 'submit' && ! in_array($item->status, ['draft', 'unpublished'], true)) {
            return back()->withErrors(['action' => 'Only drafts can be submitted for review.']);
        }

        $from = $item->status;
        $item->status = match ($action) {
            'submit' => 'in_review',
            'publish' => 'published',
            'unpublish' => 'unpublished',
            'draft' => 'draft',
        };
        if ($action === 'publish') {
            $item->publisher_id = $request->user()->id;
            $item->published_at ??= now();
        }
        $item->save();
        Cache::forget('nav:pages');
        AuditLogger::record('content.'.$action, $item, ['status' => ['from' => $from, 'to' => $item->status]]);

        $msg = match ($action) {
            'submit' => 'Submitted for review.',
            'publish' => $item->isScheduled() ? 'Scheduled for '.local_date($item->published_at, 'j M Y H:i').'.' : 'Published.',
            'unpublish' => 'Unpublished.',
            'draft' => 'Returned to draft.',
        };

        return redirect()->route('admin.content.edit', [$type, $item->id])->with('success', $msg);
    }

    public function destroy(string $type, int $id)
    {
        Gate::authorize('content.publish');
        $item = $this->find($type, $id);
        if ($item instanceof Resource) {
            PrivateFiles::delete($item->file_key);
        }
        AuditLogger::record('content.deleted', $item, ['title' => $item->title]);
        $item->delete();
        Cache::forget('nav:pages');

        return redirect()->route('admin.content.index', $type)->with('success', 'Deleted.');
    }
}
