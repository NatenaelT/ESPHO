<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

/** Photo gallery (drag-and-drop, many at once) and the Facebook import button. */
class GalleryController extends Controller
{
    public function index()
    {
        return view('admin.gallery.index', [
            'items' => GalleryItem::with('media')->orderBy('category')->orderBy('sort_order')->get(),
            'facebookReady' => (bool) (config('services.facebook.page_id') && config('services.facebook.page_token')),
        ]);
    }

    public function store(Request $request)
    {
        $files = $request->file('files') ?? [];
        $data = \Illuminate\Support\Facades\Validator::make(['files' => $files, 'category' => $request->input('category'), 'title' => $request->input('title')], [
            'files' => ['required', 'array', 'max:30'],
            'files.*' => ['image', 'max:15360'],
            'category' => ['required', Rule::in(array_keys(GalleryItem::CATEGORIES))],
            'title' => ['nullable', 'string', 'max:190'],
        ])->validate();
        $order = (int) GalleryItem::where('category', $data['category'])->max('sort_order');
        foreach ($data['files'] as $file) {
            $media = MediaController::storeImage($file, $data['title'] ?? null, $request->user()->id);
            GalleryItem::create(['category' => $data['category'], 'title' => $data['title'] ?: GalleryItem::CATEGORIES[$data['category']], 'media_id' => $media->id, 'sort_order' => ++$order]);
        }
        AuditLogger::record('gallery.added', null, ['count' => count($data['files'])]);

        return back()->with('success', count($data['files']).' photo(s) added to the gallery.');
    }

    public function update(Request $request, GalleryItem $item)
    {
        $request->merge(['is_visible' => $request->boolean('is_visible')]);
        $item->update($request->validate([
            'title' => ['required', 'string', 'max:190'],
            'caption' => ['nullable', 'string', 'max:190'],
            'category' => ['required', Rule::in(array_keys(GalleryItem::CATEGORIES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_visible' => ['boolean'],
        ]));

        return back()->with('success', 'Photo updated.');
    }

    public function destroy(GalleryItem $item)
    {
        $item->delete();

        return back()->with('success', 'Photo removed from the gallery.');
    }

    public function facebookImport()
    {
        $code = Artisan::call('social:import-facebook', ['--limit' => 50]);
        $out = trim(Artisan::output());

        return back()->with($code === 0 ? 'success' : 'error', $out ?: 'Import finished.');
    }
}
