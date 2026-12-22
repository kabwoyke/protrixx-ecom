<?php

namespace App\Domain\Orders;

/** What the customer typed at checkout. Deliberately carries no prices. */
final readonly class CheckoutDetails
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $email,
        public int $deliveryZoneId,
        public string $address,
        public ?string $note = null,
    ) {}
}
