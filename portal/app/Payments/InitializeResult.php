<?php

namespace App\Payments;

final class InitializeResult
{
    public function __construct(
        public readonly string $checkoutUrl,
        public readonly ?string $gatewayReference,
        public readonly ?string $expiresAt = null,
    ) {}
}
