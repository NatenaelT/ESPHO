<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Tickets;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        return view('member.support', [
            'tickets' => ContactMessage::where('user_id', $request->user()->id)->whereIn('kind', ['support', 'contact', 'privacy'])->withCount(['replies' => fn ($q) => $q->where('is_internal', false)])->latest()->paginate(15),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'topic' => ['nullable', Rule::in(array_keys(ContactMessage::TOPICS))],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $u = $request->user();
        $ticket = Tickets::open($u, $u->name, $u->email, $data['topic'] ?? 'other', $data['subject'], $data['message']);

        return redirect()->route('member.support.show', $ticket)->with('success', 'Your request '.$ticket->reference.' has been sent.');
    }

    private function own(Request $request, ContactMessage $ticket): void
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
    }

    public function show(Request $request, ContactMessage $ticket)
    {
        $this->own($request, $ticket);

        return view('member.support-show', ['ticket' => $ticket, 'replies' => $ticket->replies()->where('is_internal', false)->with('user')->get()]);
    }

    public function reply(Request $request, ContactMessage $ticket)
    {
        $this->own($request, $ticket);
        $data = $request->validate(['body' => [$request->boolean('close') ? 'nullable' : 'required', 'string', 'max:5000'], 'close' => ['nullable', 'boolean']]);
        if ($request->boolean('close')) {
            $ticket->update(['status' => 'closed']);

            return back()->with('success', 'Request closed. Thank you.');
        }
        Tickets::requesterReply($ticket, $request->user(), $data['body']);

        return back()->with('success', 'Reply sent.');
    }
}
