<?php

namespace App\Console\Commands;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\TransitionOrder;
use Illuminate\Console\Command;
use LogicException;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Release the stock held by unpaid orders';

    public function handle(TransitionOrder $transition): int
    {
        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('created_at', '<=', now()->subMinutes((int) config('shop.order_expiry_minutes')))
            // Someone who has just been prompted still gets time to enter their PIN.
            ->whereDoesntHave('payments', fn ($payments) => $payments->where('created_at', '>', now()->subMinutes(3)))
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->each(function (Order $order) use ($transition): void {
                try {
                    $transition->handle($order, OrderStatus::Expired);
                } catch (LogicException) {
                    // Paid between the query and the lock.
                }
            });

        return self::SUCCESS;
    }
}
