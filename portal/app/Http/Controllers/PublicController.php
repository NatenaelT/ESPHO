<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Resource;
use App\Models\Setting;
use App\Services\Notifier;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PublicController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        $upcoming = Event::live()->locale()->visibleTo($user)->where(fn ($w) => $w->where('starts_at', '>=', now()->startOfDay())->orWhere('ends_at', '>=', now()))->orderBy('starts_at')->take(3)->with('cover')->get();

        return view('public.home', [
            'mission' => Page::live()->locale()->where('slug', 'mission')->first(),
            'vision' => Page::live()->locale()->where('slug', 'vision')->first(),
            'posts' => Post::live()->locale()->visibleTo($user)->with('cover')->latest('published_at')->take(3)->get(),
            'events' => $upcoming,
            'featured' => $upcoming->first() ?? Event::live()->locale()->visibleTo($user)->with('cover')->orderByDesc('starts_at')->first(),
            'resources' => Resource::live()->locale()->visibleTo($user)->latest('published_at')->take(3)->get(),
            'contributions' => \App\Models\Contribution::published()->visibleTo($user)->with('user.profile')->latest('published_at')->take(3)->get(),
            'leaders' => \App\Models\Person::with('photo')->where('group', 'executive')->where('is_visible', true)->orderBy('sort_order')->take(8)->get(),
            'gallery' => \App\Models\GalleryItem::with('media')->where('is_visible', true)->orderBy('sort_order')->take(6)->get(),
            'partners' => Partner::where('is_approved', true)->where('kind', 'partner')->orderBy('sort_order')->with('logo')->get(),
            'stats' => self::stats(),
            'hero' => [
                'title' => Setting::get('home.hero_title', config('society.name')),
                'text' => Setting::get('home.hero_text', config('society.tagline')),
                'image' => \App\Models\GalleryItem::with('media')->where('is_visible', true)->where('category', 'care')->orderBy('sort_order')->first()?->media,
            ],
        ]);
    }

    /** "value | label" lines from Settings. */
    public static function stats(): array
    {
        return collect(preg_split('/\R/', (string) Setting::get('home.stats', '')))
            ->map(fn ($l) => array_map('trim', explode('|', $l, 2)))
            ->filter(fn ($p) => count($p) === 2 && $p[0] !== '' && $p[1] !== '')
            ->take(4)->values()->all();
    }

    public function leadership()
    {
        return view('public.leadership', [
            'people' => \App\Models\Person::with('photo')->where('group', 'executive')->where('is_visible', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function gallery(Request $request)
    {
        $cat = array_key_exists((string) $request->query('c'), \App\Models\GalleryItem::CATEGORIES) ? $request->query('c') : null;

        return view('public.gallery', [
            'items' => \App\Models\GalleryItem::with('media')->where('is_visible', true)->when($cat, fn ($q) => $q->where('category', $cat))->orderBy('sort_order')->get(),
            'cat' => $cat,
        ]);
    }

    public function offline()
    {
        return view('public.offline');
    }

    public function page(Request $request, string $slug)
    {
        $page = Page::live()->locale()->visibleTo($request->user())->where('slug', $slug)->first()
            ?? Page::live()->locale('en')->visibleTo($request->user())->where('slug', $slug)->firstOrFail();

        return view('public.page', ['page' => $page, 'siblings' => $this->sectionPages($page->section, $request)]);
    }

    private function sectionPages(string $section, Request $request)
    {
        return Page::live()->locale()->visibleTo($request->user())->where('section', $section)->orderBy('nav_order')->get(['id', 'slug', 'title', 'excerpt', 'section']);
    }

    public function about(Request $request)
    {
        $page = Page::live()->locale()->where('slug', 'about')->first();

        return view('public.section', [
            'title' => 'About the society',
            'intro' => $page,
            'pages' => $this->sectionPages('about', $request)->where('slug', '!=', 'about'),
        ]);
    }

    public function membership(Request $request)
    {
        $categories = MembershipCategory::active()->get()->map(function ($c) {
            $c->current_fee = $c->effectiveFee();

            return $c;
        });

        return view('public.membership', [
            'intro' => Page::live()->locale()->where('slug', 'membership')->first(),
            'pages' => $this->sectionPages('membership', $request)->where('slug', '!=', 'membership'),
            'categories' => $categories,
        ]);
    }

    public function programs(Request $request)
    {
        return view('public.section', [
            'title' => 'Programs & partners',
            'intro' => Page::live()->locale()->where('slug', 'programs')->first(),
            'pages' => $this->sectionPages('programs', $request)->where('slug', '!=', 'programs'),
            'partners' => Partner::where('is_approved', true)->where('kind', 'partner')->orderBy('sort_order')->with('logo')->get(),
        ]);
    }

    public function news(Request $request)
    {
        $type = $request->query('type');

        return view('public.news', [
            'posts' => Post::live()->locale()->visibleTo($request->user())
                ->when(array_key_exists((string) $type, Post::TYPES), fn ($q) => $q->where('type', $type))
                ->latest('published_at')->paginate(9)->withQueryString(),
            'type' => $type,
        ]);
    }

    public function post(Request $request, string $slug)
    {
        $post = Post::live()->locale()->where('slug', $slug)->firstOrFail();
        $this->guardMembersOnly($request, $post->visibility);

        return view('public.post', ['post' => $post, 'related' => Post::live()->locale()->visibleTo($request->user())->whereKeyNot($post->id)->latest('published_at')->take(3)->get()]);
    }

    public function events(Request $request)
    {
        $past = $request->query('when') === 'past';
        $events = Event::live()->locale()->visibleTo($request->user())
            ->when($past, fn ($q) => $q->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at'),
                fn ($q) => $q->where(fn ($w) => $w->where('starts_at', '>=', now()->startOfDay())->orWhere('ends_at', '>=', now()))->orderBy('starts_at'))
            ->paginate(12)->withQueryString();

        return view('public.events', ['events' => $events, 'past' => $past]);
    }

    public function event(Request $request, string $slug)
    {
        $event = Event::live()->locale()->where('slug', $slug)->firstOrFail();
        $this->guardMembersOnly($request, $event->visibility);

        return view('public.event', ['event' => $event->load('cover'), 'guests' => $event->people()->with('photo')->where('group', 'guest')->get(), 'speakers' => $event->people()->with('photo')->where('group', 'speaker')->get(),
            'sponsors' => $event->slug === 'espho-inauguration-2026' ? Partner::where('is_approved', true)->where('kind', 'sponsor')->orderBy('sort_order')->with('logo')->get() : collect()]);
    }

    public function resources()
    {
        return view('public.resources');
    }

    public function resource(Request $request, string $slug)
    {
        $resource = Resource::live()->locale()->where('slug', $slug)->firstOrFail();
        $canAccess = $resource->visibility === 'public' || ($request->user() && ($request->user()->membership?->isActive() || $request->user()->isStaff()));

        return view('public.resource', [
            'resource' => $resource,
            'canAccess' => $canAccess,
            'downloadUrl' => $canAccess && $resource->file_key ? URL::temporarySignedRoute('resources.download', now()->addMinutes(15), ['resource' => $resource->id]) : null,
        ]);
    }

    /** Time-limited signed download; members-only files re-check authorisation. */
    public function download(Request $request, Resource $resource)
    {
        abort_unless($resource->isLive() && $resource->file_key, 404);
        if ($resource->visibility === 'members') {
            $user = $request->user();
            abort_unless($user && ($user->membership?->isActive() || $user->isStaff()), 403, 'This resource is available to active members.');
        }
        $resource->increment('download_count');

        return Storage::disk(PrivateFiles::DISK)->download($resource->file_key, $resource->file_name);
    }

    private function guardMembersOnly(Request $request, string $visibility): void
    {
        if ($visibility === 'members') {
            $user = $request->user();
            if (! ($user && ($user->membership?->isActive() || $user->isStaff()))) {
                // Friendly members-only teaser instead of a bare error page.
                throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->view('public.members-only', ['signedIn' => (bool) $user], 403));
            }
        }
    }

    public function contact()
    {
        return view('public.contact', ['policies' => Page::live()->locale()->where('section', 'policies')->orderBy('nav_order')->get(['slug', 'title'])]);
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);
        unset($data['website']);
        $msg = ContactMessage::create($data + ['user_id' => $request->user()?->id, 'kind' => 'contact']);
        Notifier::staff(['society_admin'], 'staff_contact_message', ['subject' => $msg->subject, 'from' => $msg->name], route('admin.messages.index'));

        return back()->with('success', 'Thank you. Your message has been received and we will respond as soon as possible.');
    }

    /** Public verification with deliberately limited information. */
    public function verifyMember(string $token)
    {
        $membership = Membership::with('user.profile', 'category')->where('verification_token', $token)->first();

        return view('public.verify', ['membership' => $membership]);
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('society.locales')), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }

    public function sitemap()
    {
        $urls = collect([route('home'), route('about'), route('membership'), route('news.index'), route('events.index'), route('resources.index'), route('programs'), route('contact'), route('leadership'), route('gallery'), route('knowledge.index')]);
        Page::live()->where('visibility', 'public')->get(['slug', 'updated_at'])->each(fn ($p) => $urls->push(route('page', $p->slug)));
        Post::live()->where('visibility', 'public')->get(['slug'])->each(fn ($p) => $urls->push(route('news.show', $p->slug)));
        Event::live()->where('visibility', 'public')->get(['slug'])->each(fn ($p) => $urls->push(route('events.show', $p->slug)));
        Resource::live()->where('visibility', 'public')->get(['slug'])->each(fn ($p) => $urls->push(route('resources.show', $p->slug)));
        \App\Models\Contribution::published()->where('visibility', 'public')->get(['slug'])->each(fn ($c) => $urls->push(route('knowledge.show', $c->slug)));

        return response()->view('public.sitemap', ['urls' => $urls->unique()], 200)->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /account\nDisallow: /payments\nSitemap: ".route('sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
