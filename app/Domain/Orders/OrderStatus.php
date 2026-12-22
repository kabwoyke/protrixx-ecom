<?php

namespace App\Domain\Orders;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Refunded = 'refunded';
    case NeedsReview = 'needs_review';

    /** @return list<self> paid for, and neither cancelled nor refunded */
    public static function standingSales(): array
    {
        return [self::Paid, self::Processing, self::Shipped, self::Delivered];
    }

    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::PendingPayment => [self::Paid, self::Expired, self::Cancelled, self::NeedsReview],
            self::Expired => [self::Paid, self::NeedsReview],
            self::NeedsReview => [self::Paid, self::Cancelled, self::Refunded],
            self::Paid => [self::Processing, self::Cancelled, self::Refunded, self::NeedsReview],
            self::Processing => [self::Shipped, self::Cancelled, self::Refunded],
            self::Shipped => [self::Delivered, self::Refunded],
            self::Delivered => [self::Refunded],
            self::Cancelled => [self::NeedsReview, self::Refunded],
            self::Refunded => [],
        }, true);
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
