<?php

namespace App\Http\Controllers;

use App\Models\PaymentAttempt;
use App\Payments\FakeGateway;
use App\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** Return page: never trusts the redirect; performs server verification. */
    public function return(Request $request, string $reference)
    {
        $attempt = PaymentAttempt::with('invoice')->where('reference', $reference)->firstOrFail();
        abort_unless($attempt->invoice->user_id === $request->user()->id, 403);

        if ($attempt->isOpen()) {
            $attempt = $this->payments->verifyAttempt($attempt);
        }

        return view('member.payment-result', ['attempt' => $attempt->fresh('invoice.receipt'), 'invoice' => $attempt->invoice]);
    }

    /** Gateway webhook: HMAC over the raw body, constant-time compare, dedupe, then verify server-side. */
    public function webhook(Request $request)
    {
        $raw = $request->getContent();
        $signature = $request->header('x-chapa-signature');

        if (! $this->payments->gateway()->verifyWebhookSignature($raw, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $event = $this->payments->handleWebhook($raw, $payload);

        return response()->json(['received' => true, 'state' => $event->processing_state]);
    }

    /* Local development checkout simulator (fake driver only). */
    public function fakeCheckout(Request $request, string $ref)
    {
        abort_unless($this->payments->gateway() instanceof FakeGateway, 404);
        $attempt = PaymentAttempt::with('invoice')->where('gateway_reference', $ref)->firstOrFail();
        abort_unless($attempt->invoice->user_id === $request->user()->id, 403);

        return view('member.fake-checkout', ['attempt' => $attempt]);
    }

    public function fakeComplete(Request $request, string $ref)
    {
        abort_unless($this->payments->gateway() instanceof FakeGateway, 404);
        $attempt = PaymentAttempt::with('invoice')->where('gateway_reference', $ref)->firstOrFail();
        abort_unless($attempt->invoice->user_id === $request->user()->id, 403);
        $outcome = $request->validate(['outcome' => ['required', 'in:SUCCESS,FAILED,CANCELLED,PENDING']])['outcome'];
        FakeGateway::setOutcome($ref, $outcome);

        return redirect()->route('payments.return', ['reference' => $attempt->reference]);
    }
}
