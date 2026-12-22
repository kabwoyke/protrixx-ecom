<?php

namespace App\Events;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Raised once per real status change. Client modules hook in here. */
class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Order $order, public OrderStatus $from, public OrderStatus $to) {}
}
