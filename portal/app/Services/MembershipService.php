<?php

namespace App\Services;

use App\Models\Application;
use App\Models\FeeVersion;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MembershipService
{
    public function __construct(private InvoiceService $invoices) {}

    public function submit(Application $application): void
    {
        if (! $application->isEditable()) {
            throw new RuntimeException('This application cannot be submitted in its current state.');
        }
        $profile = $application->user->profile;
        $from = $application->state;
        $application->update([
            'state' => 'submitted',
            'submitted_on' => now(),
            'profile_snapshot' => $profile?->only(['title', 'first_name', 'middle_name', 'last_name', 'phone', 'region', 'city', 'institution', 'profession', 'specialty', 'license_number']),
        ]);
        AuditLogger::record('application.submitted', $application, ['state' => ['from' => $from, 'to' => 'submitted']]);
        Notifier::staff(['membership_officer'], 'staff_application_submitted', ['applicant' => $profile?->full_name ?? $application->user->name], route('admin.applications.show', $application));
    }

    public function startReview(Application $application, User $reviewer): void
    {
        if ($application->state !== 'submitted') {
            return;
        }
        $application->update(['state' => 'in_review', 'reviewer_id' => $reviewer->id]);
        AuditLogger::record('application.review_started', $application);
    }

    public function requestCorrection(Application $application, User $reviewer, string $reason): void
    {
        $this->assertReviewable($application);
        $application->update(['state' => 'needs_correction', 'reviewer_id' => $reviewer->id, 'decision_reason' => $reason, 'decided_at' => now()]);
        AuditLogger::record('application.correction_requested', $application, ['reason' => $reason]);
        Notifier::send($application->user, 'application_needs_correction', ['reason' => $reason], route('member.application.edit'), 'Update application');
    }

    public function reject(Application $application, User $reviewer, string $reason): void
    {
        $this->assertReviewable($application);
        $application->update(['state' => 'rejected', 'reviewer_id' => $reviewer->id, 'decision_reason' => $reason, 'decided_at' => now()]);
        AuditLogger::record('application.rejected', $application, ['reason' => $reason]);
        Notifier::send($application->user, 'application_rejected', ['reason' => $reason], route('member.dashboard'));
    }

    /** Approve: issue invoice from effective fee; zero-fee categories are activated as waived. */
    public function approve(Application $application, User $reviewer, ?string $note = null): Invoice
    {
        $this->assertReviewable($application);

        return DB::transaction(function () use ($application, $reviewer, $note) {
            $application->update(['state' => 'approved', 'reviewer_id' => $reviewer->id, 'decision_reason' => $note, 'decided_at' => now()]);
            $membership = Membership::firstOrCreate(
                ['user_id' => $application->user_id],
                ['membership_category_id' => $application->membership_category_id, 'status' => 'pending'],
            );
            if ($membership->status === 'pending') {
                $membership->update(['membership_category_id' => $application->membership_category_id]);
            }
            $invoice = $this->invoices->forMembership($application->user, $application->category, $application->type === 'renewal' ? 'renewal' : 'new', $application);
            AuditLogger::record('application.approved', $application, ['invoice' => $invoice->number]);

            if ($invoice->total_minor === 0) {
                $invoice->update(['status' => 'waived', 'paid_at' => now()]);
                $this->applyPaidInvoice($invoice->fresh(), 'waiver', 'Zero-fee category approved by '.$reviewer->name);
                AuditLogger::record('invoice.waived_zero_fee', $invoice);
            } else {
                Notifier::send($application->user, 'application_approved', ['invoice_number' => $invoice->number, 'amount' => money($invoice->total_minor, $invoice->currency)], route('member.invoices.show', $invoice), 'View and pay invoice');
            }

            return $invoice;
        });
    }

    private function assertReviewable(Application $application): void
    {
        if (! in_array($application->state, ['submitted', 'in_review'], true)) {
            throw new RuntimeException('Only submitted applications can be decided.');
        }
    }

    /**
     * Apply a paid or waived invoice: create the membership period, activate,
     * issue member number and verification token. Must be called inside the
     * fulfillment transaction with the invoice locked. Idempotent per invoice.
     */
    public function applyPaidInvoice(Invoice $invoice, string $source, string $reason): ?Membership
    {
        if (! $invoice->membership_category_id || ! in_array($invoice->purpose, ['new', 'renewal'], true)) {
            return null;
        }
        $membership = Membership::where('user_id', $invoice->user_id)->lockForUpdate()->first()
            ?? Membership::create(['user_id' => $invoice->user_id, 'membership_category_id' => $invoice->membership_category_id, 'status' => 'pending']);

        if ($membership->periods()->where('invoice_id', $invoice->id)->exists()) {
            return $membership; // already applied
        }

        $fee = $invoice->feeVersion ?? FeeVersion::find($invoice->fee_snapshot['id'] ?? null);
        [$start, $end] = $this->computePeriod($membership, $fee, now(config('society.timezone')));

        $membership->periods()->create([
            'membership_category_id' => $invoice->membership_category_id,
            'application_id' => $invoice->application_id,
            'invoice_id' => $invoice->id,
            'starts_on' => $start->toDateString(),
            'ends_on' => $end->toDateString(),
            'source' => $source === 'waiver' ? 'waiver' : ($invoice->purpose === 'renewal' ? 'renewal' : 'application'),
        ]);

        $membership->fill([
            'membership_category_id' => $invoice->membership_category_id,
            'status' => 'active',
            'starts_on' => $membership->starts_on ?? $start->toDateString(),
            'ends_on' => $end->toDateString(),
            'activation_reason' => $reason,
            'verification_token' => $membership->verification_token ?? Str::random(40),
        ])->save();

        $profile = $invoice->user->profile;
        if ($profile && ! $profile->member_no) {
            $profile->member_no = Sequence::formatted(config('society.numbering.member_prefix'), 'member');
            $profile->save();
        }

        AuditLogger::record('membership.period_applied', $membership, ['invoice' => $invoice->number, 'starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString()]);

        return $membership;
    }

    /**
     * Determine the new period. Early renewal extends from the prior expiry;
     * late renewal follows the fee version's policy (from payment date or from prior expiry).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function computePeriod(Membership $membership, ?FeeVersion $fee, Carbon $today): array
    {
        $months = $fee?->period_months ?: 12;
        $calendar = $fee?->billing_period === 'calendar';
        $priorEnd = $membership->ends_on ? Carbon::parse($membership->ends_on, config('society.timezone')) : null;

        if ($priorEnd && $priorEnd->gte($today->copy()->startOfDay())) {
            $start = $priorEnd->copy()->addDay(); // early/on-time renewal
        } elseif ($priorEnd && $fee?->late_renewal_policy === 'from_prior_expiry') {
            $start = $priorEnd->copy()->addDay();
        } else {
            $start = $today->copy()->startOfDay();
        }

        if ($calendar) {
            $end = $start->copy()->endOfYear()->startOfDay();
        } else {
            $end = $start->copy()->addMonthsNoOverflow($months)->subDay();
        }

        return [$start, $end];
    }

    /** Create (or return the open) renewal invoice for a member. */
    public function renewalInvoice(User $user): Invoice
    {
        $membership = $user->membership;
        if (! $membership || ! in_array($membership->status, ['active', 'expired'], true)) {
            throw new RuntimeException('Only active or expired memberships can be renewed.');
        }
        $open = $user->invoices()->where('purpose', 'renewal')->where('status', 'open')->latest()->first();
        if ($open) {
            return $open;
        }
        $category = MembershipCategory::findOrFail($membership->membership_category_id);

        return $this->invoices->forMembership($user, $category, 'renewal');
    }

    public function canRenewNow(Membership $membership): bool
    {
        if ($membership->status === 'expired') {
            return true;
        }

        return $membership->status === 'active' && ($membership->daysRemaining() ?? 0) <= config('society.membership.renewal_window_days');
    }

    /** Mark lapsed memberships expired. Returns number updated. */
    public function expireLapsed(): int
    {
        $today = now(config('society.timezone'))->toDateString();
        $count = 0;
        Membership::where('status', 'active')->whereDate('ends_on', '<', $today)->each(function (Membership $m) use (&$count) {
            $m->update(['status' => 'expired']);
            AuditLogger::record('membership.expired', $m, [], null);
            Notifier::send($m->user, 'membership_expired', [], route('member.dashboard'), 'Renew membership');
            $count++;
        });

        return $count;
    }

    /** Send renewal reminders on configured days before expiry; issue renewal invoice. */
    public function sendReminders(): int
    {
        $tz = config('society.timezone');
        $sent = 0;
        foreach (config('society.membership.reminder_days') as $days) {
            $target = now($tz)->addDays($days)->toDateString();
            Membership::with('user')->where('status', 'active')->whereDate('ends_on', $target)
                ->where(fn ($q) => $q->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<', now()->subHours(20)))
                ->each(function (Membership $m) use ($days, &$sent) {
                    $invoice = $this->renewalInvoice($m->user);
                    Notifier::send($m->user, 'renewal_reminder', [
                        'days' => $days, 'expiry_date' => local_date($m->ends_on), 'invoice_number' => $invoice->number,
                        'amount' => money($invoice->total_minor, $invoice->currency),
                    ], route('member.invoices.show', $invoice), 'Renew now');
                    $m->update(['last_reminder_at' => now()]);
                    $sent++;
                });
        }

        return $sent;
    }

    public function setStatus(Membership $membership, string $status, string $reason): void
    {
        if (! in_array($status, Membership::STATUSES, true)) {
            throw new RuntimeException('Invalid status.');
        }
        $from = $membership->status;
        $membership->update(['status' => $status, 'activation_reason' => $reason]);
        AuditLogger::record('membership.status_changed', $membership, ['status' => ['from' => $from, 'to' => $status], 'reason' => $reason]);
    }
}
