<?php

namespace App\Domain\Orders;

use App\Domain\Cart\Cart;
use App\Domain\Cart\CartException;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Shipping\DeliveryZone;
use App\Support\Money;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a cart into an unpaid order and reserves its stock, or does nothing at all.
 * Every price and quantity check reads the database; nothing from the browser is charged.
 */
class PlaceOrder
{
    /**
     * @param  int|null  $expectedTotal  the total in cents the customer was shown. It can only reject the order.
     */
    public function handle(Cart $cart, CheckoutDetails $details, ?int $userId = null, ?int $expectedTotal = null): Order
    {
        return DB::transaction(function () use ($cart, $details, $userId, $expectedTotal): Order {
            // Locking the cart first means a double submit waits, then finds it empty.
            $cart = Cart::query()->lockForUpdate()->find($cart->getKey());
            $items = $cart?->items()->lockForUpdate()->get();

            if (! $cart || ! $items || $items->isEmpty()) {
                throw new CartException('Your cart is empty.');
            }

            $zone = DeliveryZone::query()->active()->find($details->deliveryZoneId)
                ?? throw new CartException('Choose a delivery zone.');

            // Locked in id order, so two checkouts sharing items cannot deadlock each other.
            $variants = ProductVariant::query()
                ->whereKey($items->pluck('variant_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $products = Product::query()->published()->whereKey($variants->pluck('product_id'))->get()->keyBy('id');

            $subtotal = Money::zero();
            $lines = [];

            foreach ($items as $item) {
                $variant = $variants->get($item->variant_id);
                $product = $variant ? $products->get($variant->product_id) : null;

                if (! $variant || ! $product) {
                    throw new CartException('An item in your cart is no longer sold. Please remove it.');
                }

                if ($item->qty < 1 || $item->qty > $variant->available()) {
                    throw new CartException($variant->available() === 0
                        ? "{$product->name} has just sold out."
                        : "Only {$variant->available()} of {$product->name} left. Please lower the quantity.");
                }

                $label = $variant->getAttribute('attributes') ? " ({$variant->label()})" : '';
                $subtotal = $subtotal->add($variant->price->multiply($item->qty));
                $lines[] = [
                    'variant_id' => $variant->id,
                    'name' => $product->name.$label,
                    'sku' => $variant->sku,
                    'unit_price' => $variant->price,
                    'qty' => $item->qty,
                ];
            }

            $totals = Totals::calculate($subtotal, $zone->fee);

            if ($expectedTotal !== null && $expectedTotal !== $totals->total->cents) {
                throw new CartException('Prices have changed. Check the new total and try again.');
            }

            $order = Order::query()->create([
                'number' => now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'user_id' => $userId,
                'customer_name' => $details->name,
                'phone' => PhoneNumber::normalise($details->phone),
                'email' => $details->email,
                'status' => OrderStatus::PendingPayment,
                'delivery_zone_id' => $zone->id,
                'delivery_zone_name' => $zone->name,
                'delivery_address' => $details->address,
                'delivery_note' => $details->note,
                'subtotal' => $totals->subtotal,
                'delivery_fee' => $totals->deliveryFee,
                'discount' => $totals->discount,
                'tax' => $totals->tax,
                'total' => $totals->total,
                'access_token' => Str::random(40),
            ]);

            $order->items()->createMany($lines);

            foreach ($items as $item) {
                $variants[$item->variant_id]->increment('reserved', $item->qty);
            }

            $cart->items()->delete();

            return $order;
        }, attempts: 3);
    }
}
