<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Members submit publications, research, grants and other contributions for the knowledge hub. */
class ContributionController extends Controller
{
    private function canContribute(Request $request): bool
    {
        $u = $request->user();

        return (bool) ($u->membership?->isActive() || $u->isStaff());
    }

    private function own(Request $request, Contribution $contribution): Contribution
    {
        abort_unless($contribution->user_id === $request->user()->id, 404);

        return $contribution;
    }

    public function index(Request $request)
    {
        return view('member.contributions.index', [
            'items' => $request->user()->contributions()->latest('updated_at')->get(),
            'canContribute' => $this->canContribute($request),
        ]);
    }

    public function create(Request $request)
    {
        if (! $this->canContribute($request)) {
            return redirect()->route('member.contributions.index');
        }
        $type = array_key_exists((string) $request->query('type'), Contribution::TYPES) ? $request->query('type') : 'publication';

        return view('member.contributions.form', ['item' => new Contribution(['type' => $type, 'visibility' => 'public', 'year' => now()->year, 'grant_currency' => 'ETB'])]);
    }

    public function store(Request $request)
    {
        abort_unless($this->canContribute($request), 403, 'Knowledge-hub submissions are open to active members.');
        $item = new Contribution;
        $item->user_id = $request->user()->id;

        return $this->save($request, $item);
    }

    public function edit(Request $request, Contribution $contribution)
    {
        $item = $this->own($request, $contribution);
        if (! $item->isEditable()) {
            return redirect()->route('member.contributions.index')->with('error', 'This submission is with the reviewers and can no longer be edited.');
        }

        return view('member.contributions.form', ['item' => $item]);
    }

    public function update(Request $request, Contribution $contribution)
    {
        $item = $this->own($request, $contribution);
        abort_unless($item->isEditable(), 403, 'This submission can no longer be edited.');

        return $this->save($request, $item);
    }

    public function destroy(Request $request, Contribution $contribution)
    {
        $item = $this->own($request, $contribution);
        abort_unless($item->isEditable() || $item->status === 'rejected', 403);
        PrivateFiles::delete($item->file_key);
        AuditLogger::record('contribution.deleted', $item, ['title' => $item->title]);
        $item->delete();

        return redirect()->route('member.contributions.index')->with('success', 'Submission deleted.');
    }

    private function save(Request $request, Contribution $item)
    {
        $submit = $request->input('action') === 'submit';
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Contribution::TYPES))],
            'title' => ['required', 'string', 'max:300'],
            'authors' => [$submit ? 'required' : 'nullable', 'string', 'max:1000'],
            'abstract' => [$submit ? 'required' : 'nullable', 'string', 'max:6000'],
            'venue' => ['nullable', 'string', 'max:300'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'doi' => ['nullable', 'string', 'max:190', 'regex:/^(https?:\/\/(dx\.)?doi\.org\/|doi:)?10\.\d{4,9}\/\S+$/i'],
            'url' => ['nullable', 'url:https,http', 'max:500'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'grant_role' => ['nullable', 'string', 'max:60'],
            'grant_status' => ['nullable', Rule::in(array_keys(Contribution::GRANT_STATUSES))],
            'grant_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'grant_currency' => ['nullable', Rule::in(['ETB', 'USD', 'EUR', 'GBP'])],
            'visibility' => ['required', Rule::in(['public', 'members'])],
            'file' => ['nullable', 'file', 'max:15360', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png'],
            'no_patient_data' => [$submit ? 'accepted' : 'nullable'],
        ], [
            'doi.regex' => 'Enter a DOI such as 10.1200/JGO.19.00123.',
            'no_patient_data.accepted' => 'Please confirm the submission contains no identifiable patient information.',
            'file.max' => 'The file must be 15 MB or smaller.',
        ]);
        unset($data['file'], $data['no_patient_data']);
        $item->fill($data);

        if ($file = $request->file('file')) {
            \App\Support\ImageShrinker::shrink($file);
            $stored = PrivateFiles::store($file, 'contributions');
            if ($stored['scan_state'] === 'infected') {
                PrivateFiles::delete($stored['file_key']);

                return back()->withInput()->withErrors(['file' => 'The file was rejected by the security scan.']);
            }
            PrivateFiles::delete($item->file_key);
            $item->forceFill(['file_key' => $stored['file_key'], 'file_name' => $stored['original_name'], 'file_mime' => $stored['mime'], 'file_size' => $stored['size_bytes']]);
        }

        if ($submit) {
            $item->forceFill(['status' => 'submitted', 'submitted_at' => now()]);
        } elseif (! $item->exists) {
            $item->status = 'draft';
        }
        $item->save();
        AuditLogger::record($submit ? 'contribution.submitted' : 'contribution.saved', $item, ['type' => $item->type]);

        if ($submit) {
            Notifier::permitted('knowledge.review', 'staff_contribution_submitted', [
                'member' => $request->user()->profile?->full_name ?: $request->user()->name,
                'title' => $item->title, 'type' => strtolower($item->typeLabel()),
            ], route('admin.contributions.show', $item));

            return redirect()->route('member.contributions.index')->with('success', 'Thank you. Your submission is with the reviewers. You will be notified when it is published.');
        }

        return redirect()->route('member.contributions.edit', $item)->with('success', 'Draft saved.');
    }
}
