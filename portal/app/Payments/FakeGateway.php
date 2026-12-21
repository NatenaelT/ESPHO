<?php

namespace App\Payments;

use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Local-development / automated-test gateway. Simulates hosted checkout via a
 * local page where the developer chooses the outcome. Refuses to run in production.
 */
class FakeGateway implements PaymentGateway
{
    public function __construct(private array $config = [])
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The fake payment gateway cannot be used in production.');
        }
    }

    public function name(): string
    {
        return 'fake';
    }

    public function initialize(PaymentAttempt $attempt, array $customer, string $returnUrl): InitializeResult
    {
        $ref = 'FK'.strtoupper(substr(sha1($attempt->idempotency_key), 0, 10));
        Cache::put("fakepay:{$ref}", ['status' => 'PENDING', 'amount' => $attempt->amount_minor, 'currency' => $attempt->currency, 'merchant_reference' => $attempt->reference], 86400);

        return new InitializeResult(route('payments.fake.checkout', ['ref' => $ref]), $ref);
    }

    public function verify(string $reference): VerificationResult
    {
        $row = Cache::get("fakepay:{$reference}");
        if (! $row) {
            return new VerificationResult('UNKNOWN', null, null, null, null);
        }

        return new VerificationResult($row['status'], $row['amount'], $row['currency'], $row['merchant_reference'], $reference, $row);
    }

    public static function setOutcome(string $reference, string $status, ?int $amount = null): void
    {
        $row = Cache::get("fakepay:{$reference}");
        if ($row) {
            $row['status'] = $status;
            if ($amount !== null) {
                $row['amount'] = $amount;
            }
            Cache::put("fakepay:{$reference}", $row, 86400);
        }
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        $secret = $this->config['webhook_secret'] ?? 'fake-secret';

        return $signature !== null && hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower($signature));
    }
}
