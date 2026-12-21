<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\PaymentAttempt;
use App\Models\Receipt;
use App\Models\Refund;
use App\Models\Settlement;
use App\Services\MembershipService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    private function invoice(): Invoice
    {
        return app(MembershipService::class)->approve($this->submittedApplication(), $this->staff('membership_officer'));
    }

    public function test_bank_transfer_requires_review_and_independent_approval(): void
    {
        Storage::fake('private');
        $invoice = $this->invoice();
        $this->actingAs($invoice->user)->post(route('member.invoices.transfer', $invoice), [
            'bank_reference' => 'FT123', 'amount' => '1500.00', 'paid_on' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('slip.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('success');
        $req = ManualPaymentRequest::firstOrFail();
        $this->assertSame(150000, $req->amount_minor);

        $officer = $this->staff('finance_officer');
        $approver = $this->staff('finance_approver');

        // Approver cannot skip the officer review.
        $this->actingAsStaff($approver)->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'ok'])->assertSessionHasErrors();
        $this->assertSame('open', $invoice->fresh()->status);

        $this->actingAsStaff($officer)->get(route('admin.finance.manual.proof', $req))->assertOk();
        $this->post(route('admin.finance.manual.review', $req), ['outcome' => 'recommend', 'note' => 'Matches bank statement'])->assertSessionHas('success');
        // Officer cannot approve (no ability).
        $this->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'x'])->assertForbidden();

        $this->actingAsStaff($approver)->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'Approved'])->assertSessionHas('success');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('bank_transfer', Receipt::firstOrFail()->method);
        $this->assertSame('active', $invoice->user->membership->status);
    }

    public function test_person_holding_both_roles_cannot_approve_own_review(): void
    {
        $invoice = $this->invoice();
        $both = $this->staff('finance_officer', 'finance_approver');
        $this->actingAsStaff($both)->post(route('admin.finance.invoices.waiver', $invoice), ['explanation' => 'Hardship policy 4.2'])->assertSessionHas('success');
        $req = ManualPaymentRequest::firstOrFail();
        $this->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'self'])->assertSessionHasErrors('note');
        $this->assertSame('open', $invoice->fresh()->status);

        $this->actingAsStaff($this->staff('finance_approver'))->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'ok'])->assertSessionHas('success');
        $this->assertSame('waived', $invoice->fresh()->status);
        $this->assertSame('active', $invoice->user->membership->status);
        $this->assertSame(0, Receipt::count()); // waivers do not create payment receipts
    }

    public function test_transfer_amount_must_match_invoice(): void
    {
        $invoice = $this->invoice();
        $req = $invoice->manualRequests()->create(['kind' => 'bank_transfer', 'amount_minor' => 1000, 'submitted_by' => $invoice->user_id, 'status' => 'reviewed', 'reviewed_by' => $this->staff('finance_officer')->id]);
        $this->actingAsStaff($this->staff('finance_approver'))->post(route('admin.finance.manual.decide', $req), ['decision' => 'approve', 'note' => 'x'])->assertSessionHasErrors('note');
        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_refund_requires_independent_approval_and_cannot_exceed_receipt(): void
    {
        $invoice = $this->invoice();
        $attempt = $invoice->attempts()->create(['gateway' => 'fake', 'reference' => 'R1', 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'amount_minor' => 150000, 'state' => 'verified', 'verified_at' => now()]);
        $receipt = Receipt::create(['number' => 'RCT-1', 'invoice_id' => $invoice->id, 'payment_attempt_id' => $attempt->id, 'user_id' => $invoice->user_id, 'amount_minor' => 150000, 'method' => 'fake', 'issued_at' => now()]);
        $both = $this->staff('finance_officer', 'finance_approver');

        $this->actingAsStaff($both)->post(route('admin.finance.refunds.request', $receipt), ['amount' => '2000', 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post(route('admin.finance.refunds.request', $receipt), ['amount' => '1500', 'reason' => 'Duplicate'])->assertSessionHas('success');
        $refund = Refund::firstOrFail();
        $this->post(route('admin.finance.refunds.decide', $refund), ['decision' => 'approve', 'note' => 'self'])->assertSessionHasErrors('note');

        $this->actingAsStaff($this->staff('finance_approver'))->post(route('admin.finance.refunds.decide', $refund), ['decision' => 'approve', 'note' => 'ok'])->assertSessionHas('success');
        $this->actingAsStaff($this->staff('finance_officer'))->post(route('admin.finance.refunds.processed', $refund), ['external_reference' => 'RF1'])->assertSessionHas('success');
        $this->assertSame('refunded', $invoice->fresh()->status);
    }

    public function test_settlement_reconciliation(): void
    {
        $invoice = $this->invoice();
        $a = $invoice->attempts()->create(['gateway' => 'chapa_v2', 'reference' => 'R2', 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'amount_minor' => 150000, 'state' => 'verified', 'verified_at' => now()]);
        $this->actingAsStaff($this->staff('finance_officer'))->post(route('admin.finance.settlements.store'), [
            'batch_reference' => 'B1', 'settled_on' => now()->toDateString(), 'fee' => '52.50', 'net' => '1447.50', 'attempts' => [$a->id],
        ])->assertSessionHas('success');
        $s = Settlement::firstOrFail();
        $this->assertSame('matched', $s->status);
        $this->assertSame(150000, (int) $s->gross_minor);
        $this->assertSame(5250, (int) $s->fee_minor);
    }

    public function test_finance_exports_and_pages(): void
    {
        $this->invoice();
        $this->actingAsStaff($this->staff('finance_officer'));
        foreach (['dashboard', 'invoices', 'payments', 'manual', 'refunds', 'settlements'] as $r) {
            $this->get(route('admin.finance.'.$r))->assertOk();
        }
        $csv = $this->get(route('admin.finance.export', 'invoices'))->assertOk()->streamedContent();
        $this->assertStringContainsString('1500.00', $csv);
    }
}
