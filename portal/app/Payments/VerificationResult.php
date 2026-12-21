<?php

namespace App\Payments;

final class VerificationResult
{
    /**
     * @param  string  $status  SUCCESS | PENDING | FAILED | CANCELLED | INCOMPLETE | BLOCKED | UNKNOWN
     */
    public function __construct(
        public readonly string $status,
        public readonly ?int $amountMinor,
        public readonly ?string $currency,
        public readonly ?string $merchantReference,
        public readonly ?string $gatewayReference,
        public readonly array $payload = [],
    ) {}

    public function isSuccess(): bool
    {
        return $this->status === 'SUCCESS';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['PENDING', 'INCOMPLETE', 'UNKNOWN'], true);
    }
}
