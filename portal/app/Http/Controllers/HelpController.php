<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\HelpArticle;
use App\Services\Tickets;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Help centre (built-in user manual), support requests and guest ticket pages. */
class HelpController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q'));
        $articles = HelpArticle::visibleTo($user)->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'slug', 'category', 'audience', 'summary', 'views']);
        $results = null;
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $results = HelpArticle::visibleTo($user)->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('body', 'like', $like))
                ->orderByRaw('case when title like ? then 0 else 1 end', [$like])->take(30)->get();
        }

        return view('help.index', [
            'q' => $q,
            'results' => $results,
            'groups' => $articles->groupBy('category')->sortBy(fn ($v, $k) => array_search($k, array_keys(HelpArticle::CATEGORIES))),
            'popular' => $articles->sortByDesc('views')->take(6),
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $article = HelpArticle::visibleTo($request->user())->where('slug', $slug)->firstOrFail();
        if (! $request->session()->has('help_viewed.'.$article->id)) {
            $article->increment('views');
            $request->session()->put('help_viewed.'.$article->id, true);
        }

        return view('help.show', [
            'article' => $article,
            'related' => HelpArticle::visibleTo($request->user())->where('category', $article->category)->where('id', '!=', $article->id)->orderBy('sort_order')->take(6)->get(),
            'voted' => $request->session()->get('help_voted.'.$article->id),
        ]);
    }

    public function feedback(Request $request, string $slug)
    {
        $article = HelpArticle::visibleTo($request->user())->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['helpful' => ['required', 'in:yes,no']]);
        if (! $request->session()->has('help_voted.'.$article->id)) {
            $article->increment($data['helpful'] === 'yes' ? 'helpful_yes' : 'helpful_no');
            $request->session()->put('help_voted.'.$article->id, $data['helpful']);
        }

        return back()->with('success', $data['helpful'] === 'yes' ? 'Thanks for letting us know.' : 'Thanks. Tell us what was missing using Contact support, and we will improve this page.');
    }

    public function ticketForm(Request $request)
    {
        return view('help.ticket', ['topic' => $request->query('topic')]);
    }

    public function storeTicket(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => [$user ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => [$user ? 'nullable' : 'required', 'email', 'max:190'],
            'topic' => ['required', Rule::in(array_keys(ContactMessage::TOPICS))],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);
        $ticket = Tickets::open($user, $data['name'] ?? $user?->name, $data['email'] ?? $user?->email, $data['topic'], $data['subject'], $data['message']);

        return $user
            ? redirect()->route('member.support.show', $ticket)->with('success', 'Your request '.$ticket->reference.' has been sent. We usually reply within two working days.')
            : redirect()->to($ticket->guestUrl())->with('success', 'Your request '.$ticket->reference.' has been sent. We emailed you a link to this page so you can follow it.');
    }

    private function guestTicket(Request $request, string $reference): ContactMessage
    {
        $ticket = ContactMessage::where('reference', $reference)->where('kind', 'support')->firstOrFail();
        abort_unless(is_string($request->input('token')) && $ticket->access_token && hash_equals($ticket->access_token, $request->input('token')), 404);

        return $ticket;
    }

    public function showTicket(Request $request, string $reference)
    {
        $ticket = $this->guestTicket($request, $reference);

        return view('help.ticket-show', ['ticket' => $ticket, 'replies' => $ticket->replies()->where('is_internal', false)->with('user')->get()]);
    }

    public function replyTicket(Request $request, string $reference)
    {
        $ticket = $this->guestTicket($request, $reference);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        Tickets::requesterReply($ticket, null, $data['body']);

        return redirect()->to($ticket->guestUrl())->with('success', 'Your reply has been sent.');
    }
}
