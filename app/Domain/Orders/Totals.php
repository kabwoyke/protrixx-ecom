<?php

namespace App\Domain\Orders;

use App\Support\Money;

final readonly class Totals
{
    private function __construct(
        public Money $subtotal,
        public Money $deliveryFee,
        public Money $discount,
        public Money $tax,
        public Money $total,
    ) {}

    /** The total is whole shillings for STK Push. Tax is the VAT already inside it. */
    public static function calculate(Money $subtotal, Money $deliveryFee): self
    {
        $discount = Money::zero();
        $total = $subtotal->add($deliveryFee)->subtract($discount)->roundToShilling();
        $rate = (int) config('shop.tax_rate_bps');
        $tax = Money::cents(intdiv($total->cents * $rate + intdiv(10_000 + $rate, 2), 10_000 + $rate));

        return new self($subtotal, $deliveryFee, $discount, $tax, $total);
    }
}
