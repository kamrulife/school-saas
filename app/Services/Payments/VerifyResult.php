<?php

namespace App\Services\Payments;

final class VerifyResult
{
    public function __construct(
        public readonly bool $paid,
        public readonly ?float $amount = null,
        public readonly ?string $bankTranId = null,
        public readonly array $raw = [],
        public readonly ?string $message = null,
        public readonly bool $pending = false,
    ) {}
}
