<?php

namespace App\Payments;

use App\Models\PaymentAttempt;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Chapa v1 adapter for merchant accounts that only have the v1 API enabled.
 * v1 amounts are major-unit decimals ("1500.00"); the adapter converts to and
 * from integer minor units so the rest of the system never mixes formats.
 * Docs: https://developer.chapa.co/integrations/accept-payments
 */
class ChapaV1Gateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'chapa_v1';
    }

    private function client()
    {
        if (empty($this->config['private_key'])) {
            throw new GatewayException('Chapa secret key is not configured.');
        }

        return Http::baseUrl(rtrim($this->config['v1_base_url'] ?? 'https://api.chapa.co', '/'))
            ->withToken($this->config['private_key'])
            ->acceptJson()
            ->timeout($this->config['timeout'] ?? 20);
    }

    public function initialize(PaymentAttempt $attempt, array $customer, string $returnUrl): InitializeResult
    {
        $phone = preg_replace('/\D+/', '', (string) ($customer['phone'] ?? ''));
        if (str_starts_with($phone, '251') && strlen($phone) === 12) {
            $phone = '0'.substr($phone, 3);
        }

        try {
            $response = $this->client()->post('/v1/transaction/initialize', array_filter([
                'amount' => Money::toMajorString($attempt->amount_minor),
                'currency' => $attempt->currency,
                'email' => self::deliverableEmail($customer['email'] ?? null),
                'first_name' => $customer['first_name'] ?? null,
                'last_name' => $customer['last_name'] ?? null,
                'phone_number' => preg_match('/^0[79]\d{8}$/', $phone) ? $phone : null,
                'tx_ref' => $attempt->reference,
                'return_url' => $returnUrl,
                'customization' => ['title' => substr(config('society.short_name').' dues', 0, 16)],
            ]));
        } catch (ConnectionException $e) {
            throw new GatewayException('Could not reach Chapa: '.$e->getMessage(), 0, $e);
        }

        $url = $response->json('data.checkout_url');
        if (! $response->successful() || ! is_string($url) || $url === '') {
            Log::warning('Chapa v1 initialize failed', ['status' => $response->status(), 'reference' => $attempt->reference, 'message' => $response->json('message')]);
            throw new GatewayException('Chapa did not return a checkout URL ('.$response->status().').');
        }

        // v1 verification is by our tx_ref; the Chapa reference arrives in verify/webhook data.
        return new InitializeResult($url, null);
    }

    public function verify(string $reference): VerificationResult
    {
        try {
            $response = $this->client()->get('/v1/transaction/verify/'.rawurlencode($reference));
        } catch (ConnectionException $e) {
            throw new GatewayException('Could not reach Chapa: '.$e->getMessage(), 0, $e);
        }
        if (in_array($response->status(), [400, 404], true)) {
            return new VerificationResult('UNKNOWN', null, null, null, null, ['http' => $response->status(), 'message' => $response->json('message')]);
        }
        if (! $response->successful()) {
            throw new GatewayException('Chapa verification failed with HTTP '.$response->status());
        }

        $data = (array) $response->json('data', []);
        $status = strtolower((string) ($data['status'] ?? ''));
        $amount = null;
        try {
            $amount = isset($data['amount']) ? Money::toMinor((string) $data['amount']) : null;
        } catch (Throwable) {
            $amount = null;
        }

        return new VerificationResult(
            status: match ($status) {
                'success' => 'SUCCESS',
                'failed' => 'FAILED',
                'cancelled', 'canceled' => 'CANCELLED',
                'pending' => 'PENDING',
                default => 'UNKNOWN',
            },
            amountMinor: $amount,
            currency: $data['currency'] ?? null,
            merchantReference: $data['tx_ref'] ?? null,
            gatewayReference: null, // v1 reference is not known at initialise time
            payload: array_intersect_key($data, array_flip(['tx_ref', 'reference', 'amount', 'charge', 'currency', 'status', 'method', 'created_at', 'updated_at'])),
        );
    }

    /** x-chapa-signature: hex HMAC-SHA256 of the raw payload with the webhook secret. */
    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        $secret = $this->config['webhook_secret'] ?? null;
        if (! $secret || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower(trim($signature)));
    }

    /**
     * Chapa rejects addresses on reserved test domains (e.g. demo accounts on
     * example.test). Email is optional for Chapa, so leave those out.
     */
    private static function deliverableEmail(?string $email): ?string
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $tld = strtolower(substr(strrchr($email, '.'), 1));

        return in_array($tld, ['test', 'example', 'invalid', 'localhost', 'local'], true) || str_ends_with(strtolower($email), '@example.com') ? null : $email;
    }
}
