<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\Resource;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Public knowledge hub: society resources plus members' published research, publications and grants. */
class KnowledgeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $type = array_key_exists((string) $request->query('type'), Contribution::TYPES) ? $request->query('type') : null;
        $user = $request->user();

        $items = Contribution::published()->visibleTo($user)->with('user.profile')
            ->when($type, fn ($w) => $w->where('type', $type))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('authors', 'like', "%{$q}%")->orWhere('keywords', 'like', "%{$q}%")->orWhere('abstract', 'like', "%{$q}%")))
            ->latest('published_at')->paginate(12)->withQueryString();

        return view('public.knowledge.index', [
            'items' => $items, 'q' => $q, 'type' => $type,
            'counts' => Contribution::published()->visibleTo($user)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
            'resources' => $type || $q !== '' ? collect() : Resource::live()->locale()->visibleTo($user)->latest('published_at')->take(6)->get(),
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $item = Contribution::published()->where('slug', $slug)->with('user.profile')->firstOrFail();
        $canSee = $item->visibility === 'public' || ($request->user() && ($request->user()->membership?->isActive() || $request->user()->isStaff()));
        if (! $canSee) {
            return response()->view('public.members-only', ['signedIn' => (bool) $request->user()], 403);
        }

        return view('public.knowledge.show', ['item' => $item]);
    }

    public function download(Request $request, string $slug)
    {
        $item = Contribution::published()->where('slug', $slug)->firstOrFail();
        abort_unless($item->file_key, 404);
        if ($item->visibility === 'members') {
            $u = $request->user();
            abort_unless($u && ($u->membership?->isActive() || $u->isStaff()), 403, 'This file is available to active members.');
        }
        $item->increment('download_count');

        return Storage::disk(PrivateFiles::DISK)->download($item->file_key, $item->file_name);
    }
}
