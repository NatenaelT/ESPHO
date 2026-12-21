<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Payments\ChapaV1Gateway;
use App\Payments\ChapaV2Gateway;
use App\Payments\GatewayException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChapaAdapterTest extends TestCase
{
    private function attempt(): PaymentAttempt
    {
        $user = User::factory()->create();
        $invoice = Invoice::create(['number' => 'INV-T-1', 'user_id' => $user->id, 'purpose' => 'new', 'total_minor' => 150000, 'currency' => 'ETB', 'issued_on' => now(), 'status' => 'open']);

        return $invoice->attempts()->create(['gateway' => 'chapa_v2', 'reference' => 'ES261221ABCDEFGHIJ', 'idempotency_key' => (string) Str::uuid(), 'amount_minor' => 150000, 'currency' => 'ETB', 'state' => 'created']);
    }

    private function config(): array
    {
        return ['base_url' => 'https://api.chapa.global', 'v1_base_url' => 'https://api.chapa.co', 'private_key' => 'test_key', 'webhook_secret' => 'whsec', 'timeout' => 5];
    }

    public function test_v2_initialize_follows_contract(): void
    {
        Http::fake(['api.chapa.global/v2/payments/hosted' => Http::response(['status' => 'success', 'data' => ['checkout_url' => 'https://checkout.chapa.global/CH0Vn2VASWCi', 'expires_at' => '2026-12-22T09:30:00Z']])]);
        $attempt = $this->attempt();
        $result = (new ChapaV2Gateway($this->config()))->initialize($attempt, ['email' => 'a@b.c'], 'https://example.org/return');

        $this->assertSame('CH0Vn2VASWCi', $result->gatewayReference);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', $attempt->idempotency_key)
            && $r->hasHeader('Authorization', 'Bearer test_key')
            && $r['amount'] === 150000 && $r['currency'] === 'ETB' && $r['merchant_reference'] === $attempt->reference);
    }

    public function test_v2_verify_maps_response_and_rejects_fractional_amounts(): void
    {
        Http::fake(['api.chapa.global/v2/payments/*' => Http::sequence()
            ->push(['status' => 'success', 'data' => ['status' => 'SUCCESS', 'amount' => 150000, 'currency' => 'ETB', 'merchant_reference' => 'R1', 'chapa_reference' => 'C1']])
            ->push(['status' => 'success', 'data' => ['status' => 'SUCCESS', 'amount' => '1500.50', 'currency' => 'ETB']])
            ->push([], 500)]);
        $g = new ChapaV2Gateway($this->config());
        $r = $g->verify('C1');
        $this->assertTrue($r->isSuccess());
        $this->assertSame(150000, $r->amountMinor);
        $this->assertNull($g->verify('C1')->amountMinor);
        $this->expectException(GatewayException::class);
        $g->verify('C1');
    }

    public function test_top_level_success_without_data_success_is_not_payment_success(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'message' => 'ok', 'data' => ['status' => 'PENDING']])]);
        $this->assertFalse((new ChapaV2Gateway($this->config()))->verify('X')->isSuccess());
    }

    public function test_webhook_signature_uses_hmac_of_raw_body(): void
    {
        $g = new ChapaV2Gateway($this->config());
        $raw = '{"event":"payment.success"}';
        $this->assertTrue($g->verifyWebhookSignature($raw, hash_hmac('sha256', $raw, 'whsec')));
        $this->assertFalse($g->verifyWebhookSignature($raw.' ', hash_hmac('sha256', $raw, 'whsec')));
        $this->assertFalse($g->verifyWebhookSignature($raw, null));
        $this->assertFalse((new ChapaV2Gateway(['webhook_secret' => null] + $this->config()))->verifyWebhookSignature($raw, 'x'));
    }

    public function test_v1_adapter_converts_major_units(): void
    {
        Http::fake([
            'api.chapa.co/v1/transaction/initialize' => Http::response(['status' => 'success', 'data' => ['checkout_url' => 'https://checkout.chapa.co/checkout/payment/abc']]),
            'api.chapa.co/v1/transaction/verify/*' => Http::response(['status' => 'success', 'data' => ['status' => 'success', 'amount' => '1500.00', 'currency' => 'ETB', 'tx_ref' => 'ES261221ABCDEFGHIJ', 'reference' => 'APabc']]),
        ]);
        $g = new ChapaV1Gateway($this->config());
        $attempt = $this->attempt();
        $g->initialize($attempt, ['phone' => '+251 911 000000'], 'https://example.org/r');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'initialize') && $r['amount'] === '1500.00' && $r['tx_ref'] === $attempt->reference && $r['phone_number'] === '0911000000');
        $v = $g->verify($attempt->reference);
        $this->assertTrue($v->isSuccess());
        $this->assertSame(150000, $v->amountMinor);
    }

    public function test_reserved_test_domain_emails_are_not_sent_to_chapa(): void
    {
        Http::fake(['api.chapa.co/*' => Http::response(['status' => 'success', 'data' => ['checkout_url' => 'https://checkout.chapa.co/checkout/payment/abc']])]);
        $g = new ChapaV1Gateway($this->config());
        $attempt = $this->attempt();
        $g->initialize($attempt, ['email' => 'member8@example.test'], 'https://example.org/r');
        Http::assertSent(fn (Request $r) => ! isset($r['email']));
        $g->initialize($attempt, ['email' => 'real.person@gmail.com'], 'https://example.org/r');
        Http::assertSent(fn (Request $r) => ($r['email'] ?? null) === 'real.person@gmail.com');
    }
}
