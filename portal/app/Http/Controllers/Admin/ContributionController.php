<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\SendContentAlerts;
use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Notifications\ContentAlert;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Reviewers publish members' knowledge-hub submissions, ask for changes, or decline them. */
class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'submitted');

        return view('admin.contributions.index', [
            'items' => Contribution::with('user.profile')
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
                ->latest('updated_at')->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => Contribution::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Contribution $contribution)
    {
        return view('admin.contributions.show', ['item' => $contribution->load('user.profile', 'reviewer')]);
    }

    public function file(Contribution $contribution)
    {
        abort_unless($contribution->file_key, 404);

        return Storage::disk(PrivateFiles::DISK)->download($contribution->file_key, $contribution->file_name);
    }

    public function decide(Request $request, Contribution $contribution)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'changes', 'reject', 'unpublish'])],
            'note' => [Rule::requiredIf(in_array($request->input('decision'), ['changes', 'reject'], true)), 'nullable', 'string', 'max:3000'],
            'visibility' => ['nullable', Rule::in(['public', 'members'])],
        ]);
        $status = ['approve' => 'approved', 'changes' => 'changes_requested', 'reject' => 'rejected', 'unpublish' => 'changes_requested'][$data['decision']];
        $contribution->forceFill([
            'status' => $status, 'review_note' => $data['note'] ?? null, 'reviewer_id' => $request->user()->id, 'reviewed_at' => now(),
            'published_at' => $status === 'approved' ? ($contribution->published_at ?? now()) : null,
            'visibility' => $data['visibility'] ?? $contribution->visibility,
        ])->save();
        AuditLogger::record('contribution.'.$data['decision'], $contribution, ['status' => $status]);

        $vars = ['title' => $contribution->title, 'type' => strtolower($contribution->typeLabel()), 'note' => $data['note'] ?? ''];
        $template = ['approve' => 'contribution_approved', 'changes' => 'contribution_changes', 'reject' => 'contribution_rejected', 'unpublish' => 'contribution_changes'][$data['decision']];
        $url = $status === 'approved' ? route('knowledge.show', $contribution->slug) : route('member.contributions.index');
        Notifier::send($contribution->user, $template, $vars, $url, $status === 'approved' ? 'View it' : 'Open my submissions', 'knowledge');

        if ($status === 'approved' && $data['decision'] === 'approve') {
            $this->announce($contribution);
        }

        return redirect()->route('admin.contributions.index')->with('success', 'Decision recorded and the member has been notified.');
    }

    /** Tell other members about a newly published contribution, by their knowledge-hub preferences. */
    private function announce(Contribution $c): void
    {
        $recipients = SendContentAlerts::recipients($c->visibility === 'members')->where('id', '!=', $c->user_id);
        Notification::send($recipients, new ContentAlert(
            'knowledge', $c->title, Str::limit(($c->authors ? $c->authors.'. ' : '').strip_tags((string) $c->abstract), 280),
            route('knowledge.show', $c->slug), 'New member '.strtolower($c->typeLabel()),
        ));
    }

    public function destroy(Contribution $contribution)
    {
        PrivateFiles::delete($contribution->file_key);
        AuditLogger::record('contribution.deleted', $contribution, ['title' => $contribution->title]);
        $contribution->delete();

        return redirect()->route('admin.contributions.index')->with('success', 'Submission deleted.');
    }
}
