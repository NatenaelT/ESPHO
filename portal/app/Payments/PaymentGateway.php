<?php

namespace App\Payments;

use App\Models\PaymentAttempt;

interface PaymentGateway
{
    public function name(): string;

    /** Create a hosted checkout session. Must be idempotent for the attempt's idempotency key. */
    public function initialize(PaymentAttempt $attempt, array $customer, string $returnUrl): InitializeResult;

    /** Server-to-server verification of a payment by reference. */
    public function verify(string $reference): VerificationResult;

    /** Validate a webhook's authenticity using the raw request body. */
    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool;
}
