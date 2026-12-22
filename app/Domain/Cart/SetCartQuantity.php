<?php

namespace App\Domain\Cart;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;

/** Puts a variant in a cart at a quantity no higher than what can be sold. Zero removes it. */
class SetCartQuantity
{
    public function handle(Cart $cart, int $variantId, int $quantity): void
    {
        if ($quantity <= 0) {
            $cart->items()->where('variant_id', $variantId)->delete();

            return;
        }

        $variant = ProductVariant::query()
            ->whereIn('product_id', Product::query()->published()->select('id'))
            ->find($variantId);

        if (! $variant || $variant->available() === 0) {
            throw new CartException('That item is out of stock.');
        }

        $cart->items()->updateOrCreate(
            ['variant_id' => $variantId],
            ['qty' => min($quantity, $variant->available(), config('shop.max_line_quantity'))],
        );
    }

    /** Adds to whatever is already there. */
    public function add(Cart $cart, int $variantId, int $quantity): void
    {
        $existing = (int) $cart->items()->where('variant_id', $variantId)->value('qty');

        $this->handle($cart, $variantId, $existing + max(1, min($quantity, config('shop.max_line_quantity'))));
    }
}
