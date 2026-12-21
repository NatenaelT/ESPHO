<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Http\Request;

class PrivacyController extends Controller
{
    public function index(Request $request)
    {
        return view('member.privacy', ['requests' => ContactMessage::where('user_id', $request->user()->id)->where('kind', 'privacy')->latest()->get()]);
    }

    /** Subject access: download a copy of personal data held. */
    public function export(Request $request)
    {
        $user = $request->user()->load('profile', 'membership.periods', 'applications.documents', 'invoices.items', 'receipts');
        AuditLogger::record('privacy.data_exported', $user);
        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->only(['name', 'email', 'email_verified_at', 'created_at', 'terms_accepted_at', 'privacy_accepted_at']),
            'profile' => $user->profile?->makeHidden(['id', 'user_id'])->toArray(),
            'membership' => $user->membership?->makeHidden(['verification_token'])->toArray(),
            'applications' => $user->applications->map(fn ($a) => $a->only(['type', 'state', 'submitted_on', 'decided_at', 'decision_reason', 'statement']) + ['documents' => $a->documents->map->only(['document_type', 'original_name', 'created_at'])])->all(),
            'invoices' => $user->invoices->map->only(['number', 'total_minor', 'currency', 'status', 'issued_on', 'paid_at'])->all(),
            'receipts' => $user->receipts->map->only(['number', 'amount_minor', 'currency', 'method', 'issued_at'])->all(),
        ];

        return response()->streamDownload(fn () => print(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'my-data.json', ['Content-Type' => 'application/json']);
    }

    /** Correction or deletion request routed to administrators. Financial/audit records are retained per policy. */
    public function request(Request $request)
    {
        $data = $request->validate(['type' => ['required', 'in:correction,deletion,access'], 'details' => ['required', 'string', 'max:3000']]);
        $user = $request->user();
        $msg = ContactMessage::create([
            'user_id' => $user->id, 'kind' => 'privacy', 'name' => $user->name, 'email' => $user->email,
            'subject' => 'Privacy request: '.$data['type'], 'message' => $data['details'],
        ]);
        AuditLogger::record('privacy.request_submitted', $msg, ['type' => $data['type']]);
        Notifier::staff(['society_admin'], 'staff_contact_message', ['subject' => $msg->subject, 'from' => $user->name], route('admin.messages.index'));

        return back()->with('success', 'Your request has been recorded. We will respond within the period set out in our privacy notice.');
    }
}
