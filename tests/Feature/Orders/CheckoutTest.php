<?php

use App\Domain\Cart\CurrentCart;
use App\Domain\Cart\SetCartQuantity;
use App\Domain\Catalog\Product;
use App\Domain\Orders\Order;
use App\Domain\Shipping\DeliveryZone;
use App\Livewire\Checkout;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

function fillCart(int $shillings = 500): void
{
    $variant = Product::factory()->priced($shillings)->create()->variants()->sole();
    app(SetCartQuantity::class)->handle(app(CurrentCart::class)->findOrCreate(), $variant->id, 1);
}

function checkoutForm(DeliveryZone $zone): array
{
    return ['name' => 'Asha', 'phone' => '0712345678', 'zoneId' => (string) $zone->id, 'address' => 'Moi Avenue'];
}

it('places an order and shows it at its private link', function () {
    fillCart();
    $zone = DeliveryZone::factory()->create(['fee' => 20_000]);

    $checkout = Livewire::test(Checkout::class)->set(checkoutForm($zone))->assertSee('KES 700')->call('placeOrder');

    $order = Order::query()->sole();
    $checkout->assertRedirect(route('order', $order->access_token));
    $this->get(route('order', $order->access_token))->assertOk()->assertSee($order->number)->assertSee('noindex', false);
    $this->get('/orders/'.$order->id)->assertNotFound();
});

it('asks for the missing and wrong fields', function () {
    fillCart();

    Livewire::test(Checkout::class)
        ->set('phone', '12345')
        ->call('placeOrder')
        ->assertHasErrors(['name' => 'required', 'phone', 'zoneId' => 'required', 'address' => 'required']);

    expect(Order::query()->count())->toBe(0);
});

it('asks the shopper to confirm when a price changed after the page was shown', function () {
    fillCart(500);
    $zone = DeliveryZone::factory()->create();
    $checkout = Livewire::test(Checkout::class)->set(checkoutForm($zone));
    Product::query()->sole()->variants()->update(['price' => 90_000]);

    $checkout->call('placeOrder')->assertHasErrors('order')->assertSee('KES 1,100');

    expect(Order::query()->count())->toBe(0);
});

it('limits repeated attempts', function () {
    $zone = DeliveryZone::factory()->create();
    config(['shop.checkout_attempts_per_minute' => 2]);
    $checkout = Livewire::test(Checkout::class)->set(checkoutForm($zone));

    $checkout->call('placeOrder')->call('placeOrder')->call('placeOrder')->assertSee('Too many attempts');
});
