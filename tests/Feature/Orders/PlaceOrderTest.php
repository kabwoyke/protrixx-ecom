<?php

use App\Domain\Cart\Cart;
use App\Domain\Cart\CartException;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Orders\CheckoutDetails;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Shipping\DeliveryZone;
use Illuminate\Support\Facades\DB;

function cartWith(ProductVariant $variant, int $qty = 1): Cart
{
    $cart = Cart::query()->create(['session_id' => fake()->uuid()]);
    $cart->items()->create(['variant_id' => $variant->id, 'qty' => $qty]);

    return $cart;
}

function details(?DeliveryZone $zone = null): CheckoutDetails
{
    $zone ??= DeliveryZone::factory()->create(['fee' => 20_000]);

    return new CheckoutDetails('Asha', '0712 345 678', null, $zone->id, 'Moi Avenue');
}

function variantPriced(int $shillings, int $stock = 10): ProductVariant
{
    return Product::factory()->priced($shillings, $stock)->create()->variants()->sole();
}

it('creates an unpaid order, reserves stock and empties the cart', function () {
    $variant = variantPriced(500, stock: 10);
    $cart = cartWith($variant, 3);

    $order = app(PlaceOrder::class)->handle($cart, details());

    expect($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->phone)->toBe('254712345678')
        ->and($order->subtotal->cents)->toBe(150_000)
        ->and($order->total->cents)->toBe(170_000)
        ->and($order->items()->sole()->unit_price->cents)->toBe(50_000)
        ->and($variant->refresh()->only('stock', 'reserved'))->toBe(['stock' => 10, 'reserved' => 3])
        ->and($cart->items()->count())->toBe(0);
});

it('will not sell the last item twice', function () {
    $variant = variantPriced(500, stock: 1);
    [$first, $second] = [cartWith($variant), cartWith($variant)];
    $details = details();
    app(PlaceOrder::class)->handle($first, $details);

    expect(fn () => app(PlaceOrder::class)->handle($second, $details))->toThrow(CartException::class, 'sold out');

    expect(Order::query()->count())->toBe(1)
        ->and($variant->refresh()->reserved)->toBe(1)
        ->and($second->items()->count())->toBe(1);
});

// Without this lock two simultaneous checkouts could both pass the stock check.
it('locks the variant rows while it checks stock', function () {
    $cart = cartWith(variantPriced(500));
    $details = details();
    DB::enableQueryLog();

    app(PlaceOrder::class)->handle($cart, $details);

    expect(collect(DB::getQueryLog())->pluck('query')
        ->contains(fn (string $sql) => str_contains($sql, 'from `product_variants`') && str_ends_with($sql, 'for update')))
        ->toBeTrue();
});

it('charges the database price, not the one the shopper saw', function () {
    $variant = variantPriced(500);
    $cart = cartWith($variant);
    $variant->update(['price' => 90_000]);

    $order = app(PlaceOrder::class)->handle($cart, details());

    expect($order->items()->sole()->unit_price->cents)->toBe(90_000);
});

it('rejects the order when the total differs from the one shown', function () {
    $variant = variantPriced(500);
    $cart = cartWith($variant);

    expect(fn () => app(PlaceOrder::class)->handle($cart, details(), expectedTotal: 100))
        ->toThrow(CartException::class, 'Prices have changed');

    expect(Order::query()->count())->toBe(0)->and($variant->refresh()->reserved)->toBe(0);
});

it('keeps old orders unchanged when the catalog is edited', function () {
    $variant = variantPriced(500);
    $name = $variant->product()->value('name');
    $order = app(PlaceOrder::class)->handle(cartWith($variant), details());

    $variant->product()->update(['name' => 'Renamed']);
    $variant->delete();

    expect($order->items()->sole()->only('name', 'variant_id'))->toBe(['name' => $name, 'variant_id' => null]);
});

it('refuses a cart it cannot fulfil', function (Closure $spoil, string $message) {
    $variant = variantPriced(500);
    $cart = cartWith($variant);
    $zone = DeliveryZone::factory()->create();
    $spoil($variant, $zone);

    expect(fn () => app(PlaceOrder::class)->handle($cart, details($zone)))->toThrow(CartException::class, $message);

    expect(Order::query()->count())->toBe(0);
})->with([
    'product hidden' => [fn ($variant) => $variant->product()->update(['is_active' => false]), 'no longer sold'],
    'zone switched off' => [fn ($variant, $zone) => $zone->update(['is_active' => false]), 'delivery zone'],
    'stock reserved by others' => [fn ($variant) => $variant->increment('reserved', 10), 'sold out'],
]);

it('rounds the total to whole shillings and records the VAT inside it', function () {
    config(['shop.tax_rate_bps' => 1600]);
    $variant = variantPriced(1);
    $variant->update(['price' => 115_960]);

    $order = app(PlaceOrder::class)->handle(cartWith($variant), details(DeliveryZone::factory()->create(['fee' => 0])));

    expect($order->total->cents)->toBe(116_000)->and($order->tax->cents)->toBe(16_000);
});
