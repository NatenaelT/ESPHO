<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\TicketReply;
use App\Models\User;

/** Support tickets: opening, replies and who gets told. */
class Tickets
{
    public static function open(?User $user, string $name, string $email, string $topic, string $subject, string $message): ContactMessage
    {
        $ticket = ContactMessage::create([
            'user_id' => $user?->id, 'kind' => 'support', 'name' => $name, 'email' => $email,
            'topic' => $topic, 'subject' => $subject, 'message' => $message, 'status' => 'new', 'priority' => 'normal',
        ]);
        $vars = ['reference' => $ticket->reference, 'subject' => $ticket->subject, 'topic' => ContactMessage::TOPICS[$topic] ?? $topic, 'from' => $name];
        Notifier::permitted('support.manage', 'staff_ticket_new', $vars, route('admin.messages.show', $ticket));
        Notifier::person($user, $email, $name, 'ticket_received', $vars, $user ? route('member.support.show', $ticket) : $ticket->guestUrl(), 'View your request');

        return $ticket;
    }

    public static function requesterReply(ContactMessage $ticket, ?User $user, string $body): TicketReply
    {
        $reply = $ticket->replies()->create(['user_id' => $user?->id, 'body' => $body, 'is_staff' => false]);
        $ticket->update(['status' => 'in_progress', 'last_reply_at' => now()]);
        $vars = ['reference' => $ticket->reference, 'subject' => $ticket->subject, 'from' => $ticket->name];
        if ($ticket->handler) {
            Notifier::send($ticket->handler, 'staff_ticket_reply', $vars, route('admin.messages.show', $ticket));
        } else {
            Notifier::permitted('support.manage', 'staff_ticket_reply', $vars, route('admin.messages.show', $ticket));
        }

        return $reply;
    }

    public static function staffReply(ContactMessage $ticket, User $staff, string $body, bool $internal, ?string $status): TicketReply
    {
        $reply = $ticket->replies()->create(['user_id' => $staff->id, 'body' => $body, 'is_staff' => true, 'is_internal' => $internal]);
        $ticket->update(['status' => $status ?: ($internal ? $ticket->status : 'in_progress'), 'handled_by' => $staff->id, 'last_reply_at' => now()]);
        if (! $internal) {
            $owner = $ticket->user;
            Notifier::person($owner, $ticket->email, $ticket->name, 'ticket_reply', ['reference' => $ticket->reference, 'subject' => $ticket->subject, 'reply' => $body],
                $owner ? route('member.support.show', $ticket) : $ticket->guestUrl(), 'View and reply');
        }
        AuditLogger::record('ticket.replied', $ticket, ['internal' => $internal]);

        return $reply;
    }
}
