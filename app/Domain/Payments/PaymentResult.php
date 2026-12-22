<?php

namespace App\Domain\Payments;

/** What the gateway says about a payment. Pending means "not known yet", never "failed". */
final readonly class PaymentResult
{
    public function __construct(
        public PaymentStatus $status,
        public ?string $code = null,
        public ?string $description = null,
    ) {}
}
