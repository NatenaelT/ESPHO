<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\AuditLogger;
use App\Support\ImageShrinker;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360', 'dimensions:max_width=12000,max_height=12000'],
            'alt_text' => ['nullable', 'string', 'max:190'],
            'consent_confirmed' => ['accepted'],
        ], [
            'consent_confirmed.accepted' => 'Confirm that consent exists for any identifiable person and that the images contain no patient information.',
            'files.*.max' => 'Each picture must be 15 MB or smaller.',
        ]);
        foreach ($data['files'] as $file) {
            self::storeImage($file, $data['alt_text'] ?? null, $request->user()->id);
        }
        $n = count($data['files']);

        return back()->with('success', $n === 1 ? 'Picture uploaded.' : "{$n} pictures uploaded.");
    }

    /** Store one picture (shrunk, EXIF removed) in the public media library. */
    public function update(Request $request, Media $media)
    {
        $media->update($request->validate(['alt_text' => ['nullable', 'string', 'max:190']]));

        return back()->with('success', 'Description saved.');
    }

    /** Picture dropped into the rich text editor: stored in the media library, URL returned as JSON. */
    public function inline(Request $request)
    {
        $data = $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:15360']]);
        $media = self::storeImage($data['file'], pathinfo($data['file']->getClientOriginalName(), PATHINFO_FILENAME), $request->user()->id);

        return response()->json(['url' => $media->url(), 'alt' => $media->alt_text]);
    }

    public static function storeImage(UploadedFile $file, ?string $alt, ?int $userId): Media
    {
        ImageShrinker::shrink($file);
        $path = $file->storeAs('media/'.now()->format('Y/m'), Str::uuid().'.'.$file->extension(), 'public');
        $name = Str::limit($file->getClientOriginalName(), 180, '');
        $media = Media::create([
            'disk' => 'public', 'path' => $path, 'original_name' => $name, 'mime' => $file->getMimeType(),
            'size_bytes' => filesize($file->getRealPath()) ?: $file->getSize(),
            'alt_text' => $alt ?: Str::of(pathinfo($name, PATHINFO_FILENAME))->replace(['-', '_'], ' ')->squish()->limit(190, '')->toString(),
            'consent_confirmed' => true, 'uploaded_by' => $userId,
        ]);
        AuditLogger::record('media.uploaded', $media, ['name' => $media->original_name]);

        return $media;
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
