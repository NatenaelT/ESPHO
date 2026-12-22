<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\EventRegistrations;
use Illuminate\Http\Request;

/** Public event registration form. */
class EventRegistrationController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $user = $request->user();
        $event = Event::live()->visibleTo($user)->where('slug', $slug)->firstOrFail();
        if (! $event->acceptsRegistrations()) {
            return back()->withErrors(['email' => 'Registration for this event is closed.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[+\d\s()-]{7,40}$/'],
            'organization' => ['nullable', 'string', 'max:190'],
            'profession' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'max:0'],
        ]);
        unset($data['website']);
        $data['email'] = strtolower(trim($data['email']));
        $existing = $event->registrations()->where('email', $data['email'])->where('status', '!=', 'cancelled')->first();
        if ($existing) {
            return back()->with('success', 'You are already registered (reference '.$existing->reference.'). We sent the details to '.$existing->email.'.');
        }
        $r = EventRegistrations::register($event, $user, $data);

        return redirect()->to(route('events.show', $event->slug).'#register')->with('success', $r->status === 'waitlisted'
            ? 'The event is full, so you are on the waiting list (reference '.$r->reference.'). We will email you if a place opens.'
            : 'You are registered. Your reference is '.$r->reference.'. A confirmation is on its way to '.$r->email.'.');
    }
}
