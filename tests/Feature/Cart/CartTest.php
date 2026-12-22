<?php

use App\Domain\Cart\Cart;
use App\Domain\Cart\CurrentCart;
use App\Domain\Cart\SetCartQuantity;
use App\Domain\Catalog\Product;
use App\Livewire\CartDrawer;
use App\Livewire\ProductPage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

it('adds to a guest cart and never beyond the stock left', function () {
    $product = Product::factory()->priced(100, stock: 3)->create();
    $variant = $product->variants()->sole();

    Livewire::test(ProductPage::class, ['product' => $product])
        ->set('quantity', 2)->call('addToCart', $variant->id)
        ->set('quantity', 5)->call('addToCart', $variant->id)
        ->assertHasNoErrors();

    expect(Cart::query()->sole()->items()->sole()->qty)->toBe(3);
});

it('refuses a variant of another or hidden product', function (bool $active) {
    $page = Product::factory()->priced(100)->create();
    $other = Product::factory()->priced(100)->create(['is_active' => $active]);

    Livewire::test(ProductPage::class, ['product' => $page])
        ->call('addToCart', $other->variants()->sole()->id)
        ->assertHasErrors('cart');

    $this->assertDatabaseCount('cart_items', 0);
})->with(['another product' => true, 'hidden product' => false]);

it('changes and removes lines from the drawer', function () {
    $variant = Product::factory()->priced(100, stock: 9)->create(['name' => 'Tote'])->variants()->sole();
    app(SetCartQuantity::class)->handle(app(CurrentCart::class)->findOrCreate(), $variant->id, 1);

    Livewire::test(CartDrawer::class)
        ->assertSee('Tote')
        ->set("quantities.{$variant->id}", 4)->assertSee('KES 400')
        ->call('remove', $variant->id)->assertSee('Your cart is empty');

    $this->assertDatabaseCount('cart_items', 0);
});

it('cannot touch a line in someone else’s cart', function () {
    $variant = Product::factory()->priced(100)->create()->variants()->sole();
    $stranger = Cart::query()->create(['session_id' => 'someone-else']);
    $stranger->items()->create(['variant_id' => $variant->id, 'qty' => 2]);

    Livewire::test(CartDrawer::class)->call('remove', $variant->id);

    expect($stranger->items()->sole()->qty)->toBe(2);
});

it('merges the guest cart into the account cart on login, within stock', function () {
    $shared = Product::factory()->priced(100, stock: 5)->create()->variants()->sole();
    $guestOnly = Product::factory()->priced(100)->create()->variants()->sole();
    $user = User::factory()->create();
    Cart::query()->create(['user_id' => $user->id])->items()->create(['variant_id' => $shared->id, 'qty' => 4]);
    $guest = app(CurrentCart::class)->findOrCreate();
    app(SetCartQuantity::class)->handle($guest, $shared->id, 3);
    app(SetCartQuantity::class)->handle($guest, $guestOnly->id, 2);

    Auth::login($user);

    $cart = Cart::query()->sole();
    expect($cart->user_id)->toBe($user->id)
        ->and($cart->items()->pluck('qty', 'variant_id')->all())->toBe([$shared->id => 5, $guestOnly->id => 2]);
});
