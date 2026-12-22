<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrations
{
    public static function notify(EventRegistration $r, string $template = 'event_registered'): void
    {
        $e = $r->event;
        Notifier::person($r->user, $r->email, $r->name, $template, [
            'event' => $e->title, 'date' => local_date($e->starts_at, 'l j F Y, H:i'), 'reference' => $r->reference,
            'status' => $r->statusLabel(), 'location' => $e->is_online ? 'Online' : ($e->location ?: 'To be announced'),
        ], route('events.show', $e->slug), 'Event details');
    }

    /** New registration: waiting list when full. */
    public static function register(Event $event, ?User $user, array $data): EventRegistration
    {
        $status = $event->isFull() ? 'waitlisted' : 'registered';
        $r = $event->registrations()->create($data + ['user_id' => $user?->id, 'status' => $status]);
        self::notify($r);

        return $r;
    }
}
