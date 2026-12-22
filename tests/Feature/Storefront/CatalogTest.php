<?php

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Livewire\ProductListing;
use App\Livewire\ProductPage;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

it('shows featured and new products and hides inactive ones', function () {
    Product::factory()->featured()->priced(500)->create(['name' => 'Shown Mug']);
    Product::factory()->inactive()->priced(500)->create(['name' => 'Hidden Mug']);
    Product::factory()->create(['name' => 'Variantless Mug']);

    $this->get('/')->assertOk()->assertSee('Shown Mug')->assertDontSee('Hidden Mug')->assertDontSee('Variantless Mug');
});

it('returns 404 for a product that is not on sale', function () {
    $product = Product::factory()->inactive()->priced(500)->create();

    $this->get(route('product', $product))->assertNotFound();
});

it('returns 404 for a category under a hidden parent', function () {
    $parent = Category::factory()->inactive()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    $this->get(route('category', $child))->assertNotFound();
});

it('includes products from subcategories', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    Product::factory()->priced(100)->hasAttached($child)->create(['name' => 'Nested Item']);
    Product::factory()->priced(100)->create(['name' => 'Elsewhere Item']);

    $this->get(route('category', $parent))->assertOk()->assertSee('Nested Item')->assertDontSee('Elsewhere Item');
});

it('searches by name or SKU and treats wildcards as text', function () {
    $tote = Product::factory()->priced(100)->create(['name' => 'Canvas Tote', 'description' => null]);
    Product::factory()->priced(100)->create(['name' => 'Steel Bottle', 'description' => null]);

    Livewire::test(ProductListing::class)
        ->set('search', 'canvas')->assertSee('Canvas Tote')->assertDontSee('Steel Bottle')
        ->set('search', $tote->variants()->sole()->sku)->assertSee('Canvas Tote')->assertDontSee('Steel Bottle')
        ->set('search', '%')->assertSee('Nothing matches');
});

it('filters by price and stock', function (array $filters, string $seen, string $hidden) {
    Product::factory()->priced(100, stock: 0)->create(['name' => 'Cheap Gone']);
    Product::factory()->priced(900)->create(['name' => 'Dear Here']);

    $component = Livewire::test(ProductListing::class);
    foreach ($filters as $property => $value) {
        $component->set($property, $value);
    }

    $component->assertSee($seen)->assertDontSee($hidden);
})->with([
    'in stock only' => [['inStock' => true], 'Dear Here', 'Cheap Gone'],
    'maximum price' => [['maxPrice' => '500'], 'Cheap Gone', 'Dear Here'],
    'minimum price' => [['minPrice' => '500'], 'Dear Here', 'Cheap Gone'],
]);

it('ignores a price filter that is not an amount', function () {
    Product::factory()->priced(100)->create(['name' => 'Still Listed']);

    $this->get('/shop?min=abc&max=1e9')->assertOk()->assertSee('Still Listed');
});

it('sorts by lowest price', function () {
    Product::factory()->priced(900)->create(['name' => 'Dear']);
    Product::factory()->priced(100)->create(['name' => 'Cheap']);

    Livewire::test(ProductListing::class)
        ->set('sort', 'price_asc')->assertSeeInOrder(['Cheap', 'Dear'])
        ->set('sort', 'price_desc')->assertSeeInOrder(['Dear', 'Cheap']);
});

it('paginates twelve to a page', function () {
    Product::factory()->count(13)->priced(100)->create();

    Livewire::test(ProductListing::class)
        ->assertViewHas('products', fn ($products) => $products->count() === 12 && $products->total() === 13);
});

it('shows the price and stock of the chosen variant', function () {
    $product = Product::factory()->create();
    $product->variants()->create(['sku' => 'S', 'price' => 10_000, 'stock' => 10]);
    $large = $product->variants()->create(['sku' => 'L', 'price' => 20_000, 'stock' => 0]);

    Livewire::test(ProductPage::class, ['product' => $product])
        ->assertSee('KES 100')->assertSee('In stock')
        ->set('variantId', $large->id)->assertSee('KES 200')->assertSee('Out of stock');
});
