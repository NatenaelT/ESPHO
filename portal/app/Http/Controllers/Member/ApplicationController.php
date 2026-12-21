<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\MembershipCategory;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class ApplicationController extends Controller
{
    private function current(Request $request): ?Application
    {
        return $request->user()->applications()->with('documents', 'category')->latest()->first();
    }

    private function editable(Request $request): Application
    {
        $app = $this->current($request);
        abort_unless($app && $app->isEditable(), 403, 'Your application cannot be changed at this stage.');

        return $app;
    }

    public function edit(Request $request)
    {
        $user = $request->user();
        $application = $this->current($request);

        return view('member.application', [
            'application' => $application,
            'categories' => MembershipCategory::active()->get()->each(fn ($c) => $c->current_fee = $c->effectiveFee()),
            'profile' => $user->profile,
            'canStartNew' => ! $application || $application->state === 'rejected',
        ]);
    }

    public function save(Request $request)
    {
        $user = $request->user();
        $request->merge(['directory_opt_in' => $request->boolean('directory_opt_in'), 'communications_opt_in' => $request->boolean('communications_opt_in')]);
        $data = $request->validate(ProfileController::rules() + [
            'membership_category_id' => ['required', Rule::exists('membership_categories', 'id')->where('is_active', true)],
            'statement' => ['nullable', 'string', 'max:3000'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => 'Please confirm that the information is accurate and consent to its processing for membership.']);

        $category = \App\Models\MembershipCategory::find($data['membership_category_id']);
        if ($category?->isOrganization()) {
            $request->validate(['organization_name' => ['required'], 'organization_type' => ['required']], [
                'organization_name.required' => 'Enter the organization\'s name.', 'organization_type.required' => 'Choose the type of organization.',
            ]);
        }

        $application = $this->current($request);
        if ($application && ! $application->isEditable() && $application->state !== 'rejected') {
            return back()->withErrors(['application' => 'Your application is under review and cannot be changed.']);
        }
        if (! $application || $application->state === 'rejected') {
            $application = new Application(['user_id' => $user->id, 'state' => 'draft', 'type' => 'new']);
        }

        $profileData = collect($data)->only(array_keys(ProfileController::rules()))->all();
        $profile = $user->profile ?? $user->profile()->make();
        $profile->fill($profileData + ['consent_at' => now()]);
        $profile->user_id = $user->id;
        $profile->save();

        $application->fill(['membership_category_id' => $data['membership_category_id'], 'statement' => $data['statement'] ?? null]);
        $application->user_id = $user->id;
        $application->save();
        AuditLogger::record('application.saved', $application);

        if ($request->input('action') === 'submit') {
            return $this->submit($request);
        }

        return redirect()->route('member.application.edit')->with('success', 'Application saved as draft.');
    }

    public function submit(Request $request)
    {
        $application = $this->editable($request);
        $profile = $request->user()->profile;
        $missing = collect(['phone', 'region', 'city', 'institution', 'profession'])->filter(fn ($f) => blank($profile?->$f));
        if ($missing->isNotEmpty()) {
            return back()->withErrors(['application' => 'Please complete: '.$missing->map(fn ($f) => str_replace('_', ' ', $f))->implode(', ').'.']);
        }
        if ($application->category->requires_documents && $application->documents()->count() === 0) {
            return back()->withErrors(['application' => 'This category requires supporting documents. Please upload at least one.']);
        }
        try {
            app(MembershipService::class)->submit($application);
        } catch (RuntimeException $e) {
            return back()->withErrors(['application' => $e->getMessage()]);
        }

        return redirect()->route('member.dashboard')->with('success', 'Your application has been submitted. You can track its status here.');
    }

    public function upload(Request $request)
    {
        $application = $this->editable($request);
        $files = $request->file('files') ?? ($request->hasFile('file') ? [$request->file('file')] : null);
        $data = \Illuminate\Support\Facades\Validator::make(['document_type' => $request->input('document_type'), 'files' => $files], [
            'document_type' => ['required', Rule::in(array_keys(config('society.document_types')))],
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:'.config('society.uploads.max_kb'), 'mimes:'.implode(',', config('society.uploads.document_mimes'))],
        ], ['files.*.max' => 'Each file must be '.round(config('society.uploads.max_kb') / 1024).' MB or smaller.'])->validate();
        if ($application->documents()->count() + count($data['files']) > 10) {
            return back()->withErrors(['files' => 'You can attach up to 10 documents in total.']);
        }
        foreach ($data['files'] as $file) {
            \App\Support\ImageShrinker::shrink($file);
            $stored = PrivateFiles::store($file, 'applications/'.$application->id);
            if ($stored['scan_state'] === 'infected') {
                PrivateFiles::delete($stored['file_key']);

                return back()->withErrors(['files' => 'A file was rejected by the security scan.']);
            }
            $doc = $application->documents()->create($stored + ['document_type' => $data['document_type']]);
            AuditLogger::record('application.document_uploaded', $application, ['document' => $doc->id, 'type' => $doc->document_type]);
        }

        return back()->with('success', count($data['files']) === 1 ? 'Document uploaded.' : count($data['files']).' documents uploaded.');
    }

    public function deleteDocument(Request $request, ApplicationDocument $document)
    {
        $application = $this->editable($request);
        abort_unless($document->application_id === $application->id, 404);
        PrivateFiles::delete($document->file_key);
        $document->delete();
        AuditLogger::record('application.document_deleted', $application, ['document' => $document->id]);

        return back()->with('success', 'Document removed.');
    }

    public function download(Request $request, ApplicationDocument $document)
    {
        abort_unless($document->application->user_id === $request->user()->id, 404);

        return Storage::disk(PrivateFiles::DISK)->download($document->file_key, $document->original_name);
    }
}
