<?php

namespace App\ValueObjects;

class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly string $status,
        public readonly ?string $transactionReference = null,
        public readonly array $metadata = [],
        public readonly ?string $message = null,
    ) {
    }
}
