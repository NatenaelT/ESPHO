<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentAttempt;
use App\Models\PaymentEvent;
use App\Models\Receipt;
use App\Payments\FakeGateway;
use App\Payments\PaymentService;
use App\Payments\VerificationResult;
use App\Services\MembershipService;
use App\Models\User;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    private function approvedInvoice(int $fee = 150000): Invoice
    {
        $app = $this->submittedApplication(null, $this->category($fee));

        return app(MembershipService::class)->approve($app, $this->staff('membership_officer'));
    }

    private function startCheckout(Invoice $invoice): PaymentAttempt
    {
        $this->actingAs($invoice->user)->post(route('member.invoices.pay', $invoice))->assertRedirect();

        return PaymentAttempt::where('invoice_id', $invoice->id)->latest('id')->firstOrFail();
    }

    private function signedWebhook(array $payload)
    {
        $raw = json_encode($payload);

        return $this->call('POST', '/webhooks/chapa', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CHAPA_SIGNATURE' => hash_hmac('sha256', $raw, 'test-webhook-secret')], $raw);
    }

    public function test_successful_checkout_activates_membership_once(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        $this->assertSame('pending', $attempt->state);
        $this->assertLessThanOrEqual(20, strlen($attempt->reference));
        $this->assertSame(150000, $attempt->amount_minor);

        // Redirect back before the payment completes: pending, nothing granted.
        $this->get(route('payments.return', $attempt->reference))->assertOk()->assertSee('Payment pending');
        $this->assertSame('open', $invoice->fresh()->status);

        FakeGateway::setOutcome($attempt->gateway_reference, 'SUCCESS');
        $this->get(route('payments.return', $attempt->reference))->assertOk()->assertSee('Payment confirmed');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(1, Receipt::count());
        $this->assertSame('active', $invoice->user->membership->status);
        $this->assertNotNull($invoice->user->profile->fresh()->member_no);

        // Duplicate verification (return page reload, webhook replay, reconciliation) never repeats fulfilment.
        $service = app(PaymentService::class);
        $service->fulfill($attempt->fresh(), new VerificationResult('SUCCESS', 150000, 'ETB', $attempt->reference, $attempt->gateway_reference));
        $this->get(route('payments.return', $attempt->reference))->assertOk();
        $this->signedWebhook(['event' => 'payment.success', 'merchant_reference' => $attempt->reference, 'status' => 'success'])->assertOk();
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame(1, Receipt::count());
        $this->assertSame(1, $invoice->user->membership->periods()->count());
    }

    public function test_frontend_status_is_not_trusted(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        // Pretend the browser came back with "status=success" – gateway still says pending.
        $this->get(route('payments.return', $attempt->reference).'?status=success')->assertSee('Payment pending');
        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_amount_mismatch_never_grants_membership(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        FakeGateway::setOutcome($attempt->gateway_reference, 'SUCCESS', 100); // paid 1 birr
        $this->get(route('payments.return', $attempt->reference))->assertSee('reviewing');
        $this->assertSame('mismatch', $attempt->fresh()->state);
        $this->assertSame('open', $invoice->fresh()->status);
        $this->assertSame(0, Receipt::count());
        $this->assertSame('pending', $invoice->user->membership->status);
    }

    public function test_currency_and_reference_mismatch(): void
    {
        $invoice = $this->approvedInvoice();
        $service = app(PaymentService::class);
        $a = $this->startCheckout($invoice);
        $service->fulfill($a, new VerificationResult('SUCCESS', 150000, 'USD', $a->reference, $a->gateway_reference));
        $this->assertSame('mismatch', $a->fresh()->state);

        $invoice2 = $this->approvedInvoice();
        $b = $this->startCheckout($invoice2);
        $service->fulfill($b, new VerificationResult('SUCCESS', 150000, 'ETB', 'OTHERREF', $b->gateway_reference));
        $this->assertSame('mismatch', $b->fresh()->state);
        $this->assertSame(0, Receipt::count());
    }

    public function test_failed_and_cancelled_payments(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        FakeGateway::setOutcome($attempt->gateway_reference, 'CANCELLED');
        $this->get(route('payments.return', $attempt->reference))->assertSee('not completed');
        $this->assertSame('canceled', $attempt->fresh()->state);

        // A new attempt can be made afterwards.
        $second = $this->startCheckout($invoice);
        $this->assertNotSame($attempt->id, $second->id);
        FakeGateway::setOutcome($second->gateway_reference, 'FAILED');
        $this->get(route('payments.return', $second->reference));
        $this->assertSame('failed', $second->fresh()->state);
        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_second_paid_attempt_on_settled_invoice_is_flagged_not_fulfilled(): void
    {
        $invoice = $this->approvedInvoice();
        $a = $this->startCheckout($invoice);
        $a->update(['checkout_url' => null]); // force a second attempt
        $b = $this->startCheckout($invoice);
        $service = app(PaymentService::class);
        $service->fulfill($a, new VerificationResult('SUCCESS', 150000, 'ETB', $a->reference, $a->gateway_reference));
        $service->fulfill($b->fresh(), new VerificationResult('SUCCESS', 150000, 'ETB', $b->reference, $b->gateway_reference));
        $this->assertSame('verified', $a->fresh()->state);
        $this->assertSame('mismatch', $b->fresh()->state);
        $this->assertStringContainsString('refund', $b->fresh()->failure_reason);
        $this->assertSame(1, Receipt::count());
        $this->assertSame(1, $invoice->user->membership->periods()->count());
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $raw = json_encode(['event' => 'payment.success', 'merchant_reference' => 'X']);
        $this->call('POST', '/webhooks/chapa', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CHAPA_SIGNATURE' => 'bad'], $raw)->assertStatus(401);
        $this->call('POST', '/webhooks/chapa', [], [], [], ['CONTENT_TYPE' => 'application/json'], $raw)->assertStatus(401);
        $this->assertSame(0, PaymentEvent::count());
    }

    public function test_webhook_is_deduplicated_and_triggers_server_verification(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        $payload = ['event' => 'payment.success', 'status' => 'success', 'merchant_reference' => $attempt->reference, 'amount' => '150000', 'currency' => 'ETB'];

        // Webhook claims success but gateway verification says still pending -> nothing granted.
        $this->signedWebhook($payload)->assertOk();
        $this->assertSame('open', $invoice->fresh()->status);

        FakeGateway::setOutcome($attempt->gateway_reference, 'SUCCESS');
        $payload['updated_at'] = 'later';
        $this->signedWebhook($payload)->assertOk()->assertJson(['state' => 'processed']);
        $this->signedWebhook($payload)->assertOk(); // exact duplicate delivery
        $this->assertSame(2, PaymentEvent::count());
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(1, Receipt::count());
    }

    public function test_member_cannot_pay_or_view_another_members_invoice(): void
    {
        $invoice = $this->approvedInvoice();
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('member.invoices.show', $invoice))->assertNotFound();
        $this->post(route('member.invoices.pay', $invoice))->assertNotFound();
    }

    public function test_reconciliation_backs_off_and_expires(): void
    {
        $invoice = $this->approvedInvoice();
        $attempt = $this->startCheckout($invoice);
        $attempt->forceFill(['created_at' => now()->subHour(), 'next_verify_at' => now()->subMinute()])->save();
        $service = app(PaymentService::class);
        $steps = count(config('payments.verify_backoff'));
        for ($i = 0; $i <= $steps; $i++) {
            $attempt->refresh()->update(['next_verify_at' => now()->subMinute()]);
            $service->reconcile();
        }
        $this->assertSame('expired', $attempt->fresh()->state);
        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_fake_gateway_refuses_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        new FakeGateway;
    }
}
