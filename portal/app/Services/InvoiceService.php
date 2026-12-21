<?php

namespace App\Services;

use App\Models\Application;
use App\Models\FeeVersion;
use App\Models\Invoice;
use App\Models\MembershipCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceService
{
    /** Create a membership invoice priced strictly from the effective fee version. */
    public function forMembership(User $user, MembershipCategory $category, string $purpose, ?Application $application = null): Invoice
    {
        $fee = $category->effectiveFee();
        if (! $fee) {
            throw new RuntimeException("No effective fee version is configured for category {$category->name}.");
        }

        return DB::transaction(function () use ($user, $category, $purpose, $application, $fee) {
            $invoice = Invoice::create([
                'number' => Sequence::formatted(config('society.numbering.invoice_prefix'), 'invoice'),
                'user_id' => $user->id,
                'membership_category_id' => $category->id,
                'fee_version_id' => $fee->id,
                'application_id' => $application?->id,
                'purpose' => $purpose,
                'total_minor' => $fee->amount_minor,
                'currency' => $fee->currency,
                'issued_on' => now(config('society.timezone'))->toDateString(),
                'due_on' => now(config('society.timezone'))->addDays(config('society.membership.invoice_due_days'))->toDateString(),
                'status' => 'open',
                'fee_snapshot' => $fee->snapshot(),
            ]);
            $invoice->items()->create([
                'description' => ($purpose === 'renewal' ? 'Membership renewal' : 'Membership dues').' — '.$category->name.' ('.$this->periodLabel($fee).')',
                'quantity' => 1,
                'unit_minor' => $fee->amount_minor,
                'amount_minor' => $fee->amount_minor,
            ]);
            AuditLogger::record('invoice.issued', $invoice, ['total_minor' => $invoice->total_minor, 'purpose' => $purpose]);

            return $invoice;
        });
    }

    public function periodLabel(FeeVersion $fee): string
    {
        return $fee->billing_period === 'calendar' ? 'calendar year' : $fee->period_months.' months';
    }

    public function void(Invoice $invoice, string $reason): void
    {
        if ($invoice->status !== 'open') {
            throw new RuntimeException('Only open invoices can be voided.');
        }
        $invoice->update(['status' => 'void']);
        AuditLogger::record('invoice.voided', $invoice, ['reason' => $reason]);
    }
}
