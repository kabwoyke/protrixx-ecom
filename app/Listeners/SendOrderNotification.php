<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusUpdated;

class SendOrderNotification
{
    public function handle(OrderStatusChanged $event): void
    {
        if (OrderStatusUpdated::covers($event->to)) {
            $event->order->notify(new OrderStatusUpdated($event->to));
        }
    }
}
