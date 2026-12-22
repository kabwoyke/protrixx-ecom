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

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
