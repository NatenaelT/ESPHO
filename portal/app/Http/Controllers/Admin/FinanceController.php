<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ManualPaymentRequest;
use App\Models\PaymentAttempt;
use App\Models\Receipt;
use App\Models\Refund;
use App\Models\Settlement;
use App\Payments\PaymentService;
use App\Services\AuditLogger;
use App\Services\InvoiceService;
use App\Services\Notifier;
use App\Services\PrivateFiles;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class FinanceController extends Controller
{
    private function range(Request $request): array
    {
        $tz = config('society.timezone');
        $from = $request->query('from') ? Carbon::parse($request->query('from'), $tz)->startOfDay() : now($tz)->startOfYear();
        $to = $request->query('to') ? Carbon::parse($request->query('to'), $tz)->endOfDay() : now($tz)->endOfDay();

        return [$from->utc(), $to->utc(), $from->copy()->timezone($tz)->toDateString(), $to->copy()->timezone($tz)->toDateString()];
    }

    /** Distinguishes accrued dues, paid invoices, gateway verification and settled funds. */
    public function dashboard(Request $request)
    {
        [$from, $to, $fromD, $toD] = $this->range($request);
        $receipts = Receipt::whereBetween('issued_at', [$from, $to]);
        $verifiedGateway = PaymentAttempt::where('state', 'verified')->where('gateway', '!=', 'manual')->whereBetween('verified_at', [$from, $to]);

        return view('admin.finance.dashboard', [
            'from' => $from, 'to' => $to,
            'accrued' => Invoice::whereIn('status', ['open', 'paid'])->whereDate('issued_on', '>=', $fromD)->whereDate('issued_on', '<=', $toD)->sum('total_minor'),
            'outstanding' => Invoice::where('status', 'open')->sum('total_minor'),
            'gross' => (clone $receipts)->sum('amount_minor'),
            'byMethod' => (clone $receipts)->select('method', DB::raw('sum(amount_minor) as total'), DB::raw('count(*) as n'))->groupBy('method')->get(),
            'gatewayVerified' => (clone $verifiedGateway)->sum('amount_minor'),
            'refunded' => Refund::where('status', 'processed')->whereBetween('processed_at', [$from, $to])->sum('amount_minor'),
            'settledGross' => Settlement::whereDate('settled_on', '>=', $fromD)->whereDate('settled_on', '<=', $toD)->sum('gross_minor'),
            'settledFees' => Settlement::whereDate('settled_on', '>=', $fromD)->whereDate('settled_on', '<=', $toD)->sum('fee_minor'),
            'settledNet' => Settlement::whereDate('settled_on', '>=', $fromD)->whereDate('settled_on', '<=', $toD)->sum('net_minor'),
            'unsettled' => PaymentAttempt::where('state', 'verified')->where('gateway', '!=', 'manual')->doesntHave('settlementItem')->sum('amount_minor'),
            'exceptions' => PaymentAttempt::with('invoice')->whereIn('state', ['mismatch', 'expired'])->latest()->take(10)->get(),
            'waived' => Invoice::where('status', 'waived')->whereBetween('updated_at', [$from, $to])->count(),
        ]);
    }

    public function invoices(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.finance.invoices', [
            'invoices' => Invoice::with('user', 'category')
                ->when($request->query('status'), fn ($w, $s) => $w->where('status', $s))
                ->when($request->query('purpose'), fn ($w, $p) => $w->where('purpose', $p))
                ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('number', 'like', "%{$q}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))))
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function invoice(Invoice $invoice)
    {
        return view('admin.finance.invoice', ['invoice' => $invoice->load('user.profile', 'items', 'attempts', 'receipt.refunds', 'manualRequests.submitter', 'category')]);
    }

    public function voidInvoice(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        try {
            $service->void($invoice, $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['void' => $e->getMessage()]);
        }

        return back()->with('success', 'Invoice voided.');
    }

    /** Finance officer prepares a waiver; an independent approver must decide it. */
    public function requestWaiver(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['explanation' => ['required', 'string', 'max:1000']]);
        abort_unless($invoice->status === 'open', 422);
        $req = $invoice->manualRequests()->create([
            'kind' => 'waiver', 'amount_minor' => $invoice->total_minor, 'explanation' => $data['explanation'],
            'submitted_by' => $request->user()->id, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'status' => 'reviewed',
        ]);
        AuditLogger::record('waiver.requested', $req, ['invoice' => $invoice->number, 'explanation' => $data['explanation']]);
        Notifier::staff(['finance_approver'], 'staff_approval_needed', ['item' => 'Waiver for invoice '.$invoice->number], route('admin.finance.manual.show', $req));

        return back()->with('success', 'Waiver request sent for independent approval.');
    }

    public function payments(Request $request)
    {
        return view('admin.finance.payments', [
            'attempts' => PaymentAttempt::with('invoice.user')
                ->when($request->query('state'), fn ($w, $s) => $w->where('state', $s))
                ->when($request->query('q'), fn ($w, $q) => $w->where(fn ($s) => $s->where('reference', 'like', "%{$q}%")->orWhere('gateway_reference', 'like', "%{$q}%")))
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function reverify(PaymentAttempt $attempt, PaymentService $payments)
    {
        if (! $attempt->isOpen()) {
            return back()->withErrors(['verify' => 'Only open attempts can be re-verified.']);
        }
        $attempt = $payments->verifyAttempt($attempt);
        AuditLogger::record('payment.manual_reverify', $attempt, ['state' => $attempt->state]);

        return back()->with('success', 'Verification result: '.$attempt->state.'.');
    }

    public function manualRequests(Request $request)
    {
        return view('admin.finance.manual', [
            'requests' => ManualPaymentRequest::with('invoice.user', 'submitter')
                ->when($request->query('status', 'open') === 'open', fn ($w) => $w->whereIn('status', ['submitted', 'reviewed']), fn ($w) => $w->where('status', $request->query('status')))
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function manualRequest(ManualPaymentRequest $manual)
    {
        return view('admin.finance.manual-show', ['req' => $manual->load('invoice.user.profile', 'submitter', 'reviewer', 'approver')]);
    }

    public function proof(ManualPaymentRequest $manual)
    {
        abort_unless($manual->proof_file_key, 404);
        AuditLogger::record('manual_payment.proof_viewed', $manual);

        return Storage::disk(PrivateFiles::DISK)->response($manual->proof_file_key, 'transfer-proof-'.$manual->id, ['Content-Type' => $manual->proof_mime, 'Cache-Control' => 'no-store, private']);
    }

    public function reviewManual(Request $request, ManualPaymentRequest $manual)
    {
        $data = $request->validate(['outcome' => ['required', 'in:recommend,reject'], 'note' => ['required', 'string', 'max:1000']]);
        abort_unless($manual->status === 'submitted', 422, 'Already reviewed.');
        if ($manual->submitted_by === $request->user()->id) {
            return back()->withErrors(['note' => 'You cannot review a request you submitted.']);
        }
        $manual->update([
            'status' => $data['outcome'] === 'recommend' ? 'reviewed' : 'rejected',
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['note'],
            'decided_at' => $data['outcome'] === 'reject' ? now() : null,
        ]);
        AuditLogger::record('manual_payment.reviewed', $manual, ['outcome' => $data['outcome'], 'note' => $data['note']]);
        if ($data['outcome'] === 'recommend') {
            Notifier::staff(['finance_approver'], 'staff_approval_needed', ['item' => 'Bank transfer for invoice '.$manual->invoice->number], route('admin.finance.manual.show', $manual));
        } else {
            Notifier::send($manual->submitter, 'manual_payment_rejected', ['invoice_number' => $manual->invoice->number, 'reason' => $data['note']], route('member.invoices.show', $manual->invoice));
        }

        return back()->with('success', 'Review recorded.');
    }

    public function decideManual(Request $request, ManualPaymentRequest $manual, PaymentService $payments)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['required', 'string', 'max:1000']]);
        $user = $request->user();
        if (in_array($user->id, array_filter([$manual->submitted_by, $manual->reviewed_by]), true)) {
            return back()->withErrors(['note' => 'An approver cannot decide a request they submitted or reviewed.']);
        }
        if ($data['decision'] === 'reject') {
            abort_unless($manual->status === 'reviewed', 422);
            $manual->update(['status' => 'rejected', 'approved_by' => $user->id, 'decided_at' => now(), 'decision_note' => $data['note']]);
            AuditLogger::record('manual_payment.rejected', $manual, ['note' => $data['note']]);
            if ($manual->kind === 'bank_transfer') {
                Notifier::send($manual->submitter, 'manual_payment_rejected', ['invoice_number' => $manual->invoice->number, 'reason' => $data['note']], route('member.invoices.show', $manual->invoice));
            }

            return back()->with('success', 'Request rejected.');
        }
        try {
            $manual->update(['decision_note' => $data['note']]);
            $payments->fulfillManual($manual, $user);
        } catch (RuntimeException $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return back()->with('success', 'Approved. The invoice is settled and the membership updated.');
    }

    public function refunds()
    {
        return view('admin.finance.refunds', ['refunds' => Refund::with('receipt.user', 'requester', 'approver')->latest()->paginate(25)]);
    }

    public function requestRefund(Request $request, Receipt $receipt)
    {
        $data = $request->validate(['amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'], 'reason' => ['required', 'string', 'max:1000']]);
        $amount = Money::toMinor($data['amount']);
        $already = $receipt->refunds()->whereIn('status', ['requested', 'approved', 'processed'])->sum('amount_minor');
        if ($amount <= 0 || $amount + $already > $receipt->amount_minor) {
            return back()->withErrors(['amount' => 'Refund total cannot exceed the receipt amount.']);
        }
        $refund = $receipt->refunds()->create(['amount_minor' => $amount, 'reason' => $data['reason'], 'requested_by' => $request->user()->id, 'status' => 'requested']);
        AuditLogger::record('refund.requested', $refund, ['receipt' => $receipt->number, 'amount_minor' => $amount, 'reason' => $data['reason']]);
        Notifier::staff(['finance_approver'], 'staff_approval_needed', ['item' => 'Refund on receipt '.$receipt->number], route('admin.finance.refunds'));

        return back()->with('success', 'Refund request sent for independent approval.');
    }

    public function decideRefund(Request $request, Refund $refund)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['required', 'string', 'max:1000']]);
        abort_unless($refund->status === 'requested', 422);
        if ($refund->requested_by === $request->user()->id) {
            return back()->withErrors(['note' => 'You cannot approve your own refund request.']);
        }
        $refund->update(['status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'approved_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['note']]);
        AuditLogger::record('refund.'.($data['decision'] === 'approve' ? 'approved' : 'rejected'), $refund, ['note' => $data['note']]);

        return back()->with('success', 'Refund decision recorded.');
    }

    public function markRefundProcessed(Request $request, Refund $refund)
    {
        $data = $request->validate(['external_reference' => ['required', 'string', 'max:100']]);
        abort_unless($refund->status === 'approved', 422, 'Refund must be approved first.');
        DB::transaction(function () use ($refund, $data) {
            $refund->update(['status' => 'processed', 'processed_at' => now(), 'external_reference' => $data['external_reference']]);
            $receipt = $refund->receipt;
            if ($receipt->refunds()->where('status', 'processed')->sum('amount_minor') >= $receipt->amount_minor) {
                $receipt->invoice->update(['status' => 'refunded']);
            }
            AuditLogger::record('refund.processed', $refund, ['external_reference' => $data['external_reference']]);
        });

        return back()->with('success', 'Refund marked as processed. Review the member\'s membership status if the refund cancels the period.');
    }

    public function settlements()
    {
        return view('admin.finance.settlements', [
            'settlements' => Settlement::withCount('items')->latest('settled_on')->paginate(20),
            'unsettled' => PaymentAttempt::with('invoice')->where('state', 'verified')->where('gateway', '!=', 'manual')->doesntHave('settlementItem')->orderBy('verified_at')->get(),
        ]);
    }

    /** Record a gateway settlement batch and match it to verified payments. */
    public function storeSettlement(Request $request)
    {
        $data = $request->validate([
            'batch_reference' => ['required', 'string', 'max:100', 'unique:settlements,batch_reference'],
            'settled_on' => ['required', 'date'],
            'fee' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'net' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'bank_reference' => ['nullable', 'string', 'max:100'],
            'attempts' => ['required', 'array', 'min:1'],
            'attempts.*' => ['integer', 'exists:payment_attempts,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($data, $request) {
            $attempts = PaymentAttempt::whereIn('id', $data['attempts'])->where('state', 'verified')->doesntHave('settlementItem')->lockForUpdate()->get();
            $gross = $attempts->sum('amount_minor');
            $fee = Money::toMinor($data['fee']);
            $net = Money::toMinor($data['net']);
            $settlement = Settlement::create([
                'batch_reference' => $data['batch_reference'], 'settled_on' => $data['settled_on'], 'gross_minor' => $gross,
                'fee_minor' => $fee, 'net_minor' => $net, 'bank_reference' => $data['bank_reference'] ?? null,
                'status' => $gross - $fee === $net ? 'matched' : 'discrepancy', 'notes' => $data['notes'] ?? null, 'recorded_by' => $request->user()->id,
            ]);
            foreach ($attempts as $a) {
                $settlement->items()->create(['payment_attempt_id' => $a->id, 'amount_minor' => $a->amount_minor]);
            }
            AuditLogger::record('settlement.recorded', $settlement, ['gross' => $gross, 'fee' => $fee, 'net' => $net, 'status' => $settlement->status]);
        });

        return back()->with('success', 'Settlement recorded.');
    }

    public function export(Request $request, string $type)
    {
        abort_unless(in_array($type, ['invoices', 'receipts', 'payments'], true), 404);
        [$from, $to, $fromD, $toD] = $this->range($request);
        AuditLogger::record('finance.exported', null, ['type' => $type, 'from' => $from->toDateString(), 'to' => $to->toDateString()]);

        [$header, $rows] = match ($type) {
            'invoices' => [['number', 'member', 'email', 'purpose', 'category', 'total_etb', 'status', 'issued_on', 'due_on', 'paid_at'],
                Invoice::with('user', 'category')->whereDate('issued_on', '>=', $fromD)->whereDate('issued_on', '<=', $toD)->orderBy('id')->get()
                    ->map(fn ($i) => [$i->number, $i->user->name, $i->user->email, $i->purpose, $i->category?->name, Money::toMajorString($i->total_minor), $i->status, $i->issued_on->toDateString(), $i->due_on?->toDateString(), $i->paid_at ? local_date($i->paid_at, 'Y-m-d H:i') : ''])],
            'receipts' => [['number', 'invoice', 'member', 'amount_etb', 'method', 'issued_at'],
                Receipt::with('invoice', 'user')->whereBetween('issued_at', [$from, $to])->orderBy('id')->get()
                    ->map(fn ($r) => [$r->number, $r->invoice->number, $r->user->name, Money::toMajorString($r->amount_minor), $r->method, local_date($r->issued_at, 'Y-m-d H:i')])],
            'payments' => [['reference', 'gateway', 'gateway_reference', 'invoice', 'amount_etb', 'state', 'created_at', 'verified_at', 'failure_reason'],
                PaymentAttempt::with('invoice')->whereBetween('created_at', [$from, $to])->orderBy('id')->get()
                    ->map(fn ($a) => [$a->reference, $a->gateway, $a->gateway_reference, $a->invoice->number, Money::toMajorString($a->amount_minor), $a->state, local_date($a->created_at, 'Y-m-d H:i'), $a->verified_at ? local_date($a->verified_at, 'Y-m-d H:i') : '', $a->failure_reason])],
        };

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, "{$type}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
