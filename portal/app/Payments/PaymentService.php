<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\PaymentAttempt;
use App\Models\PaymentEvent;
use App\Models\Receipt;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use App\Services\Notifier;
use App\Services\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Invoice-based payment orchestration: durable attempts, hosted checkout,
 * server verification, and transactional, idempotent fulfillment.
 * Frontend/redirect status is never trusted.
 */
class PaymentService
{
    public function __construct(private PaymentGateway $gateway, private MembershipService $memberships) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }

    /** Start (or resume) hosted checkout for an invoice. Returns the attempt with checkout URL. */
    public function startCheckout(Invoice $invoice, User $user): PaymentAttempt
    {
        if ($invoice->user_id !== $user->id) {
            throw new RuntimeException('Invoice does not belong to this user.');
        }
        if (! $invoice->isPayable()) {
            throw new RuntimeException('This invoice is not payable.');
        }

        // A hosted Chapa checkout session is single-use: once the payer has opened it,
        // reopening the same URL fails with "Retry failed, please re-initiate the payment
        // again". So each time the member clicks "Pay" we start a brand-new transaction
        // (fresh reference and checkout URL) instead of resending an earlier one. Any
        // earlier attempt is left open so its webhook or verification can still reconcile
        // if it was in fact paid; fulfilment is idempotent (one receipt per invoice).
        $attempt = $invoice->attempts()->create([
            'gateway' => $this->gateway->name(),
            'reference' => self::newReference(),
            'idempotency_key' => (string) Str::uuid(),
            'amount_minor' => $invoice->total_minor,
            'currency' => $invoice->currency,
            'state' => 'created',
            'expires_at' => now()->addMinutes(config('payments.attempt_ttl_minutes')),
        ]);

        $profile = $user->profile;
        try {
            $result = $this->gateway->initialize($attempt, [
                'first_name' => $profile?->first_name ?? Str::before($user->name, ' '),
                'last_name' => $profile?->last_name ?? Str::after($user->name, ' '),
                'email' => $user->email,
                'phone' => $profile?->phone,
            ], route('payments.return', ['reference' => $attempt->reference]));
        } catch (GatewayException $e) {
            $attempt->update(['state' => 'failed', 'failure_reason' => Str::limit($e->getMessage(), 250)]);
            throw $e;
        }

        $attempt->update([
            'state' => 'pending',
            'checkout_url' => $result->checkoutUrl,
            'gateway_reference' => $result->gatewayReference,
            'expires_at' => $result->expiresAt ? now()->parse($result->expiresAt) : $attempt->expires_at,
            'next_verify_at' => now()->addMinutes(2),
        ]);
        AuditLogger::record('payment.attempt_started', $attempt, ['invoice' => $invoice->number, 'amount_minor' => $attempt->amount_minor]);

        return $attempt;
    }

    /** Merchant reference: unique, ≤ 20 characters. */
    public static function newReference(): string
    {
        return 'ES'.now()->format('ymd').strtoupper(Str::random(10)); // 18 chars
    }

    /**
     * Verify an attempt with the gateway and fulfill if (and only if) it is
     * SUCCESS with matching currency, exact amount and expected references.
     */
    public function verifyAttempt(PaymentAttempt $attempt): PaymentAttempt
    {
        if (! $attempt->isOpen() || $attempt->gateway !== $this->gateway->name()) {
            return $attempt; // never verify an attempt through a different gateway/API version
        }

        try {
            $result = $this->gateway->verify($attempt->gateway_reference ?: $attempt->reference);
        } catch (GatewayException $e) {
            $this->scheduleRetry($attempt, $e->getMessage());

            return $attempt->fresh();
        }

        if ($result->isSuccess()) {
            return $this->fulfill($attempt, $result);
        }

        if ($result->isPending()) {
            $this->scheduleRetry($attempt, 'Gateway status '.$result->status);

            return $attempt->fresh();
        }

        $state = $result->status === 'CANCELLED' ? 'canceled' : 'failed';
        $attempt->update(['state' => $state, 'failure_reason' => 'Gateway status '.$result->status, 'gateway_payload' => $result->payload, 'next_verify_at' => null]);
        AuditLogger::record('payment.attempt_'.$state, $attempt, ['status' => $result->status], null);

        return $attempt->fresh();
    }

    private function scheduleRetry(PaymentAttempt $attempt, string $reason): void
    {
        $backoff = config('payments.verify_backoff');
        $n = $attempt->verify_attempts;
        if ($n >= count($backoff)) {
            $attempt->update(['state' => 'expired', 'failure_reason' => 'Unresolved after bounded retries: '.Str::limit($reason, 150), 'next_verify_at' => null]);
            Notifier::staff(['finance_officer'], 'staff_payment_exception', ['reference' => $attempt->reference, 'reason' => 'unresolved after retries'], route('admin.finance.payments'));

            return;
        }
        $attempt->update([
            'state' => 'pending',
            'verify_attempts' => $n + 1,
            'next_verify_at' => now()->addMinutes($backoff[$n]),
            'failure_reason' => Str::limit($reason, 250),
        ]);
    }

    /** Transactional, idempotent fulfillment. Safe under duplicate, reordered and concurrent calls. */
    public function fulfill(PaymentAttempt $attempt, VerificationResult $result): PaymentAttempt
    {
        $fulfilledInvoice = null;

        $attempt = DB::transaction(function () use ($attempt, $result, &$fulfilledInvoice) {
            $invoice = Invoice::whereKey($attempt->invoice_id)->lockForUpdate()->firstOrFail();
            $attempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->state === 'verified') {
                return $attempt; // already fulfilled by a concurrent/duplicate call
            }

            $mismatch = match (true) {
                $result->currency !== $attempt->currency || $attempt->currency !== $invoice->currency => 'currency mismatch',
                $result->amountMinor === null || $result->amountMinor !== $attempt->amount_minor || $attempt->amount_minor !== $invoice->total_minor => 'amount mismatch',
                $result->merchantReference !== null && $result->merchantReference !== $attempt->reference => 'reference mismatch',
                $attempt->gateway_reference !== null && $result->gatewayReference !== null && $result->gatewayReference !== $attempt->gateway_reference => 'gateway reference mismatch',
                default => null,
            };

            if ($mismatch) {
                $attempt->update(['state' => 'mismatch', 'failure_reason' => $mismatch, 'gateway_payload' => $result->payload, 'next_verify_at' => null]);
                AuditLogger::record('payment.mismatch', $attempt, ['reason' => $mismatch, 'reported_amount' => $result->amountMinor, 'reported_currency' => $result->currency], null);

                return $attempt;
            }

            if ($invoice->fulfilled_at !== null || $invoice->status !== 'open') {
                // Paid twice (e.g. two checkouts) – never fulfil again; route to manual review/refund.
                $attempt->update(['state' => 'mismatch', 'failure_reason' => 'invoice already settled – review for refund', 'gateway_payload' => $result->payload, 'verified_at' => now(), 'next_verify_at' => null]);
                AuditLogger::record('payment.duplicate_payment', $attempt, ['invoice' => $invoice->number], null);

                return $attempt;
            }

            $attempt->update(['state' => 'verified', 'verified_at' => now(), 'gateway_payload' => $result->payload, 'next_verify_at' => null, 'failure_reason' => null]);
            $this->settleInvoice($invoice, $attempt, $this->gateway->name());
            $fulfilledInvoice = $invoice;

            return $attempt;
        });

        if ($attempt->state === 'mismatch') {
            Notifier::staff(['finance_officer'], 'staff_payment_exception', ['reference' => $attempt->reference, 'reason' => $attempt->failure_reason], route('admin.finance.payments'));
        }
        if ($fulfilledInvoice) {
            $this->notifyPaid($fulfilledInvoice->fresh('receipt', 'user'));
        }

        return $attempt;
    }

    /** Inside a transaction with the invoice locked: mark paid, one receipt, apply membership. */
    private function settleInvoice(Invoice $invoice, PaymentAttempt $attempt, string $method): Receipt
    {
        $invoice->update(['status' => 'paid', 'paid_at' => now(), 'fulfilled_at' => now()]);
        $receipt = Receipt::create([
            'number' => Sequence::formatted(config('society.numbering.receipt_prefix'), 'receipt'),
            'invoice_id' => $invoice->id,
            'payment_attempt_id' => $attempt->id,
            'user_id' => $invoice->user_id,
            'amount_minor' => $attempt->amount_minor,
            'currency' => $attempt->currency,
            'method' => $method,
            'issued_at' => now(),
        ]);
        $this->memberships->applyPaidInvoice($invoice, 'payment', 'Payment verified ('.$method.') receipt '.$receipt->number);
        AuditLogger::record('invoice.paid', $invoice, ['receipt' => $receipt->number, 'attempt' => $attempt->reference, 'method' => $method], auth()->id());

        return $receipt;
    }

    private function notifyPaid(Invoice $invoice): void
    {
        Notifier::send($invoice->user, 'payment_received', [
            'invoice_number' => $invoice->number,
            'receipt_number' => $invoice->receipt?->number,
            'amount' => money($invoice->total_minor, $invoice->currency),
        ], route('member.dashboard'), 'View membership');
    }

    /** Record an authenticated webhook, deduplicate, and trigger server-side verification. */
    public function handleWebhook(string $rawBody, array $payload): PaymentEvent
    {
        $digest = hash('sha256', $rawBody);
        $reference = $payload['merchant_reference'] ?? $payload['tx_ref'] ?? null;
        $chapaRef = $payload['chapa_reference'] ?? $payload['reference'] ?? null;

        try {
            $event = PaymentEvent::create([
                'gateway' => $this->gateway->name(),
                'event_identifier' => Str::limit(implode(':', array_filter([$payload['event'] ?? null, $chapaRef, $payload['status'] ?? null, $payload['updated_at'] ?? null])), 150, ''),
                'digest' => $digest,
                'payment_reference' => $reference ?? $chapaRef,
                'processing_state' => 'received',
                'payload' => $payload,
            ]);
        } catch (QueryException) {
            return PaymentEvent::where('digest', $digest)->firstOrFail(); // duplicate delivery
        }

        $isPayment = ($payload['webhook_type'] ?? 'payment') === 'payment' && ! str_starts_with((string) ($payload['event'] ?? ''), 'payout');
        if (! $isPayment) {
            $event->update(['processing_state' => 'ignored', 'processed_at' => now()]);

            return $event;
        }

        $attempt = PaymentAttempt::query()
            ->when($reference, fn ($q) => $q->where('reference', $reference))
            ->when(! $reference && $chapaRef, fn ($q) => $q->where('gateway_reference', $chapaRef))
            ->when(! $reference && ! $chapaRef, fn ($q) => $q->whereRaw('1 = 0'))
            ->first();

        if (! $attempt) {
            $event->update(['processing_state' => 'ignored', 'processed_at' => now()]);

            return $event;
        }

        $event->payment_attempt_id = $attempt->id;
        try {
            $this->verifyAttempt($attempt); // webhook content is only a trigger; verification decides
            $event->processing_state = 'processed';
        } catch (\Throwable $e) {
            Log::error('Webhook processing failed', ['event' => $event->id, 'error' => $e->getMessage()]);
            $event->processing_state = 'failed';
        }
        $event->processed_at = now();
        $event->save();

        return $event;
    }

    /** Scheduled reconciliation of unresolved attempts. */
    public function reconcile(int $limit = 50): int
    {
        $count = 0;
        PaymentAttempt::whereIn('state', ['created', 'pending'])
            ->where('gateway', $this->gateway->name())
            ->where(fn ($q) => $q->whereNull('next_verify_at')->orWhere('next_verify_at', '<=', now()))
            ->where('created_at', '<=', now()->subMinute())
            ->orderBy('id')->limit($limit)->get()
            ->each(function (PaymentAttempt $a) use (&$count) {
                $this->verifyAttempt($a);
                $count++;
            });

        return $count;
    }

    /** Fulfil an independently approved manual bank transfer or waiver. */
    public function fulfillManual(ManualPaymentRequest $request, User $approver): void
    {
        $invoice = null;
        DB::transaction(function () use ($request, $approver, &$invoice) {
            $invoice = Invoice::whereKey($request->invoice_id)->lockForUpdate()->firstOrFail();
            $request = ManualPaymentRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'reviewed') {
                throw new RuntimeException('Request must be reviewed by a finance officer before approval.');
            }
            if (in_array($approver->id, array_filter([$request->submitted_by, $request->reviewed_by]), true)) {
                throw new RuntimeException('An approver cannot approve a request they submitted or reviewed.');
            }
            if ($invoice->status !== 'open') {
                throw new RuntimeException('Invoice is no longer open.');
            }

            $request->update(['status' => 'approved', 'approved_by' => $approver->id, 'decided_at' => now()]);

            if ($request->kind === 'waiver') {
                $invoice->update(['status' => 'waived', 'paid_at' => now(), 'fulfilled_at' => now()]);
                $this->memberships->applyPaidInvoice($invoice, 'waiver', 'Waiver approved by '.$approver->name);
                AuditLogger::record('invoice.waived', $invoice, ['request' => $request->id]);

                return;
            }

            if ($request->amount_minor !== $invoice->total_minor) {
                throw new RuntimeException('Transfer amount must equal the invoice total. Use an adjustment for partial payments.');
            }
            $attempt = $invoice->attempts()->create([
                'gateway' => 'manual',
                'reference' => 'MB'.now()->format('ymd').strtoupper(Str::random(10)),
                'idempotency_key' => (string) Str::uuid(),
                'gateway_reference' => Str::limit($request->bank_reference, 100, ''),
                'amount_minor' => $request->amount_minor,
                'currency' => $invoice->currency,
                'state' => 'verified',
                'verified_at' => now(),
            ]);
            $this->settleInvoice($invoice, $attempt, 'bank_transfer');
            AuditLogger::record('manual_payment.approved', $request, ['invoice' => $invoice->number]);
        });

        $invoice->refresh();
        if ($invoice->status === 'paid') {
            $this->notifyPaid($invoice->load('receipt', 'user'));
        }
    }
}
