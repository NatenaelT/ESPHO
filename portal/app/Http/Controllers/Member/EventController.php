<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrations;
use Illuminate\Http\Request;

/** The member's own event registrations. */
class EventController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();

        return view('member.events', [
            'registrations' => EventRegistration::with('event')->where(fn ($w) => $w->where('user_id', $u->id)->orWhere('email', $u->email))->latest()->get(),
            'upcoming' => Event::live()->visibleTo($u)->where('registration_mode', 'internal')->where('starts_at', '>=', now())->orderBy('starts_at')->take(5)->get(),
        ]);
    }

    public function cancel(Request $request, EventRegistration $registration)
    {
        $u = $request->user();
        abort_unless($registration->user_id === $u->id || $registration->email === $u->email, 404);
        if (! in_array($registration->status, ['cancelled', 'attended'], true)) {
            $registration->update(['status' => 'cancelled']);
            EventRegistrations::notify($registration, 'event_registration_status');
        }

        return back()->with('success', 'Your registration has been cancelled.');
    }
}
