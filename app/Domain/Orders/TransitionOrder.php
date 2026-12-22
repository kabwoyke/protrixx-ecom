<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\ProductVariant;
use App\Events\OrderStatusChanged;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only way an order changes status, and therefore the only place stock moves after checkout.
 *
 * A pending_payment order holds a reservation. Leaving that status releases it, and becoming paid
 * takes the units out of stock. No other status holds anything.
 */
class TransitionOrder
{
    public function handle(Order $order, OrderStatus $to): Order
    {
        return DB::transaction(function () use ($order, $to): Order {
            $locked = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canBecome($to)) {
                throw new LogicException("An order cannot go from {$from->value} to {$to->value}.");
            }

            $releasing = $from === OrderStatus::PendingPayment;
            $taking = $to === OrderStatus::Paid;

            if ($releasing || $taking) {
                $this->moveStock($locked, $releasing, $taking);
            }

            $locked->update(['status' => $to]);
            $order->setAttribute('status', $to)->syncOriginalAttribute('status');
            OrderStatusChanged::dispatch($locked, $from, $to);

            return $locked;
        }, attempts: 3);
    }

    private function moveStock(Order $order, bool $releasing, bool $taking): void
    {
        $variants = ProductVariant::query()
            ->whereKey($order->items->pluck('variant_id')->filter())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // Without a reservation, the units must still be free. Check them all before touching any.
        if ($taking && ! $releasing) {
            foreach ($order->items as $item) {
                if (($variants->get($item->variant_id)?->available() ?? 0) < $item->qty) {
                    throw new InsufficientStock("Not enough stock left for {$item->name}.");
                }
            }
        }

        foreach ($order->items as $item) {
            $variant = $variants->get($item->variant_id);

            if (! $variant) {
                continue;
            }

            if ($releasing) {
                $variant->reserved = max(0, $variant->reserved - $item->qty);
            }

            if ($taking) {
                $variant->stock = max(0, $variant->stock - $item->qty);
            }

            $variant->save();
        }
    }
}
