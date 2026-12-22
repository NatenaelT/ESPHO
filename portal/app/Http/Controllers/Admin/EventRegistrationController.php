<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EventRegistrations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Event registrations: list, view, add, edit, cancel, delete and export. */
class EventRegistrationController extends Controller
{
    private function filtered(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return EventRegistration::with('event')
            ->when($request->query('event'), fn ($w, $e) => $w->where('event_id', $e))
            ->when($request->query('status'), fn ($w, $s) => $w->where('status', $s))
            ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('reference', 'like', "%{$q}%")->orWhere('organization', 'like', "%{$q}%")));
    }

    public function index(Request $request)
    {
        $event = $request->query('event') ? Event::find($request->query('event')) : null;

        return view('admin.registrations.index', [
            'registrations' => $this->filtered($request)->latest()->paginate(30)->withQueryString(),
            'events' => Event::orderByDesc('starts_at')->pluck('title', 'id')->all(),
            'event' => $event,
            'counts' => $event ? $event->registrations()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status') : collect(),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->orderBy('event_id')->orderBy('name')->get();
        AuditLogger::record('registrations.exported', null, ['count' => $rows->count()]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Event', 'Event date', 'Name', 'Email', 'Phone', 'Organization', 'Profession', 'Status', 'Notes', 'Registered at']);
            foreach ($rows as $r) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, [
                    $r->reference, $r->event?->title, local_date($r->event?->starts_at, 'Y-m-d H:i'), $r->name, $r->email, $r->phone, $r->organization, $r->profession, $r->statusLabel(), $r->notes, local_date($r->created_at, 'Y-m-d H:i'),
                ]));
            }
            fclose($out);
        }, 'event-registrations-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(EventRegistration $registration)
    {
        return view('admin.registrations.show', ['r' => $registration->load('event', 'user')]);
    }

    public function create(Request $request)
    {
        return view('admin.registrations.form', ['r' => new EventRegistration(['event_id' => $request->query('event'), 'status' => 'confirmed']), 'events' => Event::orderByDesc('starts_at')->pluck('title', 'id')->all()]);
    }

    public function edit(EventRegistration $registration)
    {
        return view('admin.registrations.form', ['r' => $registration, 'events' => Event::orderByDesc('starts_at')->pluck('title', 'id')->all()]);
    }

    private function rules(): array
    {
        return [
            'event_id' => ['required', 'exists:events,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:190'],
            'profession' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(EventRegistration::STATUSES))],
            'notify' => ['nullable', 'boolean'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $notify = $request->boolean('notify');
        unset($data['notify']);
        $data['email'] = strtolower(trim($data['email']));
        $data['user_id'] = User::where('email', $data['email'])->value('id');
        $r = EventRegistration::create($data);
        AuditLogger::record('registration.created', $r, ['reference' => $r->reference]);
        if ($notify) {
            EventRegistrations::notify($r);
        }

        return redirect()->route('admin.registrations.show', $r)->with('success', 'Registration '.$r->reference.' added.');
    }

    public function update(Request $request, EventRegistration $registration)
    {
        $data = $request->validate($this->rules());
        $notify = $request->boolean('notify');
        unset($data['notify']);
        $registration->fill($data);
        $statusChanged = $registration->isDirty('status');
        $diff = AuditLogger::diff($registration);
        $registration->save();
        AuditLogger::record('registration.updated', $registration, $diff);
        if ($notify && $statusChanged) {
            EventRegistrations::notify($registration, 'event_registration_status');
        }

        return redirect()->route('admin.registrations.show', $registration)->with('success', 'Registration saved.');
    }

    public function destroy(EventRegistration $registration)
    {
        AuditLogger::record('registration.deleted', $registration, ['reference' => $registration->reference, 'email' => $registration->email]);
        $event = $registration->event_id;
        $registration->delete();

        return redirect()->route('admin.registrations.index', ['event' => $event])->with('success', 'Registration deleted.');
    }
}
