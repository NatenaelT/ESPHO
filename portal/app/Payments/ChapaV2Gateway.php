<?php

namespace App\Payments;

use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chapa v2 hosted checkout adapter.
 * Docs: https://docs.chapa.global/docs/v2/integrations/accept-payment
 */
class ChapaV2Gateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'chapa_v2';
    }

    private function client()
    {
        if (empty($this->config['private_key'])) {
            throw new GatewayException('Chapa private key is not configured.');
        }

        return Http::baseUrl(rtrim($this->config['base_url'], '/'))
            ->withToken($this->config['private_key'])
            ->acceptJson()
            ->timeout($this->config['timeout'] ?? 20);
    }

    public function initialize(PaymentAttempt $attempt, array $customer, string $returnUrl): InitializeResult
    {
        try {
            $response = $this->client()
                ->withHeaders(['Idempotency-Key' => $attempt->idempotency_key])
                ->post('/v2/payments/hosted', [
                    'amount' => $attempt->amount_minor, // integer cents
                    'currency' => $attempt->currency,
                    'merchant_reference' => $attempt->reference,
                    'customer' => array_filter([
                        'first_name' => $customer['first_name'] ?? null,
                        'last_name' => $customer['last_name'] ?? null,
                        'email' => self::deliverableEmail($customer['email'] ?? null),
                        'phone_number' => $customer['phone'] ?? null,
                    ]),
                    'return_url' => $returnUrl,
                    'customization' => ['title' => config('society.short_name').' membership'],
                    'meta' => ['invoice' => $attempt->invoice->number],
                ]);
        } catch (ConnectionException $e) {
            throw new GatewayException('Could not reach Chapa: '.$e->getMessage(), 0, $e);
        }

        $url = $response->json('data.checkout_url');
        if (! $response->successful() || ! is_string($url) || $url === '') {
            Log::warning('Chapa initialize failed', ['status' => $response->status(), 'reference' => $attempt->reference, 'message' => $response->json('message')]);
            throw new GatewayException('Chapa did not return a checkout URL ('.$response->status().').');
        }

        // The final path segment of the checkout URL is the Chapa payment reference.
        $gatewayRef = basename(parse_url($url, PHP_URL_PATH) ?: '') ?: null;

        return new InitializeResult($url, $gatewayRef, $response->json('data.expires_at'));
    }

    public function verify(string $reference): VerificationResult
    {
        try {
            $response = $this->client()->get('/v2/payments/'.rawurlencode($reference).'/verify');
        } catch (ConnectionException $e) {
            throw new GatewayException('Could not reach Chapa: '.$e->getMessage(), 0, $e);
        }

        if ($response->status() === 404) {
            return new VerificationResult('UNKNOWN', null, null, null, null, ['http' => 404]);
        }
        if (! $response->successful()) {
            throw new GatewayException('Chapa verification failed with HTTP '.$response->status());
        }

        $data = (array) $response->json('data', []);
        $amount = $data['amount'] ?? null;

        return new VerificationResult(
            status: strtoupper((string) ($data['status'] ?? 'UNKNOWN')),
            amountMinor: self::integerAmount($amount),
            currency: $data['currency'] ?? null,
            merchantReference: $data['merchant_reference'] ?? null,
            gatewayReference: $data['chapa_reference'] ?? null,
            payload: array_intersect_key($data, array_flip(['chapa_reference', 'merchant_reference', 'amount', 'currency', 'status', 'payment_method', 'service_fee', 'created_at', 'updated_at'])),
        );
    }

    /** Accept only whole-number cent amounts; anything else is treated as unknown (mismatch). */
    public static function integerAmount(mixed $amount): ?int
    {
        if (is_int($amount)) {
            return $amount;
        }
        if (is_float($amount) && floor($amount) === $amount) {
            return (int) $amount;
        }
        if (is_string($amount) && preg_match('/^\d+(\.0+)?$/', $amount)) {
            return (int) $amount;
        }

        return null;
    }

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
