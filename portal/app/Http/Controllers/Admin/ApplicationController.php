<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\MembershipCategory;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $state = $request->query('state', 'queue');
        $q = trim((string) $request->query('q'));
        $applications = Application::with('user.profile', 'category')
            ->when($state === 'queue', fn ($w) => $w->whereIn('state', ['submitted', 'in_review']))
            ->when($state !== 'queue' && in_array($state, Application::STATES, true), fn ($w) => $w->where('state', $state))
            ->when($request->query('category'), fn ($w, $c) => $w->where('membership_category_id', $c))
            ->when($q, fn ($w) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderByRaw('submitted_on is null')->orderBy('submitted_on')
            ->paginate(20)->withQueryString();

        return view('admin.applications.index', ['applications' => $applications, 'state' => $state, 'categories' => MembershipCategory::orderBy('sort_order')->get()]);
    }

    public function show(Request $request, Application $application, MembershipService $service)
    {
        if ($application->state === 'submitted') {
            $service->startReview($application, $request->user());
        }
        $application->load('user.profile', 'category', 'documents', 'reviewer', 'invoice');

        return view('admin.applications.show', [
            'application' => $application,
            'history' => AuditLog::with('actor')->where('entity_type', 'Application')->where('entity_id', $application->id)->latest('created_at')->get(),
        ]);
    }

    public function decide(Request $request, Application $application, MembershipService $service)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,correction'],
            'reason' => ['required_if:decision,reject,correction', 'nullable', 'string', 'max:1000'],
        ], ['reason.required_if' => 'Please give a reason the applicant will see.']);

        try {
            match ($data['decision']) {
                'approve' => $service->approve($application, $request->user(), $data['reason'] ?? null),
                'reject' => $service->reject($application, $request->user(), $data['reason']),
                'correction' => $service->requestCorrection($application, $request->user(), $data['reason']),
            };
        } catch (RuntimeException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return redirect()->route('admin.applications.index')->with('success', 'Decision recorded and the applicant has been notified.');
    }

    /** Credentials are visible only to authorised reviewers; every access is audited. */
    public function document(ApplicationDocument $document)
    {
        abort_if($document->scan_state === 'infected', 403, 'File quarantined.');
        AuditLogger::record('application.document_viewed', $document->application, ['document' => $document->id]);

        return Storage::disk(PrivateFiles::DISK)->response($document->file_key, $document->original_name, [
            'Content-Type' => $document->mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($document->original_name).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Delete an application that has no invoice (drafts, rejected or withdrawn ones). */
    public function destroy(Application $application)
    {
        if ($application->invoice()->exists()) {
            return back()->withErrors(['reason' => 'This application has an invoice, so it is kept for the financial records. Reject or close it instead.']);
        }
        foreach ($application->documents as $doc) {
            PrivateFiles::delete($doc->file_key);
        }
        AuditLogger::record('application.deleted', $application, ['applicant' => $application->user?->email, 'state' => $application->state]);
        $application->delete();

        return redirect()->route('admin.applications.index')->with('success', 'Application deleted.');
    }
}
