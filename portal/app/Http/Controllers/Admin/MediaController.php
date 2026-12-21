<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Public images for content. Identifiable images require confirmed consent. */
class MediaController extends Controller
{
    public function index()
    {
        return view('admin.media.index', ['media' => Media::latest()->paginate(24)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
            'alt_text' => ['required', 'string', 'max:190'],
            'consent_confirmed' => ['accepted'],
        ], ['consent_confirmed.accepted' => 'Confirm that consent exists for any identifiable person and that the image contains no patient information.']);
        $file = $data['file'];
        $path = $file->storeAs('media/'.now()->format('Y/m'), Str::uuid().'.'.$file->extension(), 'public');
        $media = Media::create([
            'disk' => 'public', 'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 180, ''), 'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(), 'alt_text' => $data['alt_text'], 'consent_confirmed' => true, 'uploaded_by' => $request->user()->id,
        ]);
        AuditLogger::record('media.uploaded', $media, ['name' => $media->original_name]);

        return back()->with('success', 'Image uploaded.');
    }

    public function destroy(Media $media)
    {
        Gate::authorize('content.publish');
        Storage::disk($media->disk)->delete($media->path);
        AuditLogger::record('media.deleted', $media, ['name' => $media->original_name]);
        $media->delete();

        return back()->with('success', 'Image deleted.');
    }
}
