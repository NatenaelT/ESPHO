<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use App\Services\Tickets;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** One message or support ticket: read the conversation, reply, add internal notes, close or delete. */
class TicketController extends Controller
{
    public function show(ContactMessage $message)
    {
        return view('admin.messages-show', [
            'ticket' => $message,
            'replies' => $message->replies()->with('user')->get(),
            'others' => ContactMessage::where('email', $message->email)->where('id', '!=', $message->id)->latest()->take(5)->get(),
        ]);
    }

    public function reply(Request $request, ContactMessage $message)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'internal' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['new', 'in_progress', 'closed'])],
            'priority' => ['nullable', Rule::in(array_keys(ContactMessage::PRIORITIES))],
        ]);
        if (! empty($data['priority'])) {
            $message->update(['priority' => $data['priority']]);
        }
        Tickets::staffReply($message, $request->user(), $data['body'], $request->boolean('internal'), $data['status'] ?? null);

        return back()->with('success', $request->boolean('internal') ? 'Internal note added.' : 'Reply sent to '.$message->name.'.');
    }

    public function destroy(ContactMessage $message)
    {
        AuditLogger::record('message.deleted', $message, ['subject' => $message->subject, 'reference' => $message->reference]);
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Message deleted.');
    }
}
