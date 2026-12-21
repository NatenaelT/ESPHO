<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Payments\GatewayException;
use App\Payments\PaymentService;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use App\Services\Notifier;
use App\Services\PrivateFiles;
use App\Support\Money;
use Illuminate\Http\Request;
use RuntimeException;

class BillingController extends Controller
{
    private function own(Request $request, Invoice $invoice): Invoice
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        return $invoice;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('member.invoices', [
            'invoices' => $user->invoices()->with('receipt')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Invoice $invoice)
    {
        $this->own($request, $invoice)->load('items', 'receipt', 'manualRequests', 'attempts');

        return view('member.invoice', [
            'invoice' => $invoice,
            'bankInstructions' => Setting::get('finance.bank_instructions'),
            'pendingTransfer' => $invoice->manualRequests->whereIn('status', ['submitted', 'reviewed'])->first(),
            'print' => $request->boolean('print'),
        ]);
    }

    public function pay(Request $request, Invoice $invoice, PaymentService $payments)
    {
        $this->own($request, $invoice);
        try {
            $attempt = $payments->startCheckout($invoice, $request->user());
        } catch (GatewayException) {
            return back()->withErrors(['payment' => 'We could not reach the payment provider. Please try again in a few minutes.']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->away($attempt->checkout_url);
    }

    /** Member submits evidence of an approved manual bank transfer for finance review. */
    public function transfer(Request $request, Invoice $invoice)
    {
        $this->own($request, $invoice);
        abort_unless($invoice->isPayable(), 422, 'This invoice is not payable.');
        if ($invoice->manualRequests()->whereIn('status', ['submitted', 'reviewed'])->exists()) {
            return back()->withErrors(['transfer' => 'A transfer for this invoice is already awaiting review.']);
        }
        $data = $request->validate([
            'bank_reference' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'regex:/^\d{1,9}([.,]\d{1,2})?$/'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'proof' => ['required', 'file', 'max:'.config('society.uploads.max_kb'), 'mimes:pdf,jpg,jpeg,png'],
        ]);
        $stored = PrivateFiles::store($data['proof'], 'transfers/'.$invoice->id);
        $req = $invoice->manualRequests()->create([
            'kind' => 'bank_transfer',
            'bank_reference' => $data['bank_reference'],
            'amount_minor' => Money::toMinor(str_replace(',', '.', $data['amount'])),
            'paid_on' => $data['paid_on'],
            'proof_file_key' => $stored['file_key'],
            'proof_mime' => $stored['mime'],
            'submitted_by' => $request->user()->id,
            'status' => 'submitted',
        ]);
        AuditLogger::record('manual_payment.submitted', $req, ['invoice' => $invoice->number, 'amount_minor' => $req->amount_minor]);
        Notifier::staff(['finance_officer'], 'staff_manual_payment', ['invoice_number' => $invoice->number], route('admin.finance.manual.show', $req));

        return back()->with('success', 'Thank you. Your transfer details were submitted and will be verified by the finance team.');
    }

    public function receipt(Request $request, Receipt $receipt)
    {
        abort_unless($receipt->user_id === $request->user()->id, 404);

        return view('member.receipt', ['receipt' => $receipt->load('invoice.items', 'user.profile')]);
    }

    public function renew(Request $request, MembershipService $service)
    {
        $membership = $request->user()->membership;
        if (! $membership || ! $service->canRenewNow($membership)) {
            return back()->withErrors(['renew' => 'Renewal is not available yet for your membership.']);
        }
        try {
            $invoice = $service->renewalInvoice($request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['renew' => $e->getMessage()]);
        }

        return redirect()->route('member.invoices.show', $invoice)->with('success', 'Your renewal invoice is ready.');
    }
}
