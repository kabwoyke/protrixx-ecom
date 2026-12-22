<?php

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Customers\Role;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');
    $this->withoutVite();
});

function signIn(Role $role): void
{
    test()->actingAs(tap(User::factory()->create())->assignRole($role));
}

function productForm(array $variant = []): array
{
    return [
        'name' => 'Canvas Tote',
        'slug' => 'canvas-tote',
        'variants' => [array_merge(['sku' => 'TOTE-1', 'price' => '1250.50', 'stock' => 4, 'attributes' => ['Colour' => 'Red']], $variant)],
    ];
}

it('lets an owner add a product that then appears on the storefront', function () {
    signIn(Role::Owner);
    $category = Category::factory()->create();
    Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([...productForm(), 'categories' => [$category->id], 'images' => [UploadedFile::fake()->image('tote.jpg', 900, 1200)]])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::query()->with(['variants', 'categories', 'media'])->sole();
    expect($product->variants->sole()->price->cents)->toBe(125_050)
        ->and($product->variants->sole()->label())->toBe('Red')
        ->and($product->categories->modelKeys())->toBe([$category->id])
        ->and($product->getFirstMedia('images')->hasGeneratedConversion('card'))->toBeTrue();

    $this->get('/products/canvas-tote')->assertOk()->assertSee('Canvas Tote')->assertSee('KES 1,250.50');
});

it('keeps prices and options intact when a product is saved again', function () {
    signIn(Role::Staff);
    $product = Product::factory()->create();
    $product->variants()->create(['sku' => 'A-1', 'price' => 99_905, 'stock' => 3, 'attributes' => ['Size' => 'M']]);

    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->call('save')
        ->assertHasNoFormErrors();

    $variant = $product->variants()->sole();
    expect($variant->price->cents)->toBe(99_905)->and($variant->getAttribute('attributes'))->toBe(['Size' => 'M']);
});

it('rejects a bad price or stock', function (string $field, mixed $value) {
    signIn(Role::Owner);
    Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm(productForm([$field => $value]))
        ->call('create')
        ->assertHasFormErrors(["variants.0.{$field}"]);

    expect(Product::query()->count())->toBe(0);
})->with([
    'zero price' => ['price', '0'],
    'three decimals' => ['price', '10.555'],
    'negative price' => ['price', '-5'],
    'negative stock' => ['stock', -1],
]);

it('does not let a category move under its own child', function () {
    signIn(Role::Owner);
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    Livewire::test(EditCategory::class, ['record' => $parent->id])
        ->fillForm(['parent_id' => $child->id])
        ->call('save')
        ->assertHasFormErrors(['parent_id']);

    expect($parent->refresh()->parent_id)->toBeNull();
});

it('lets only the owner delete a product', function () {
    signIn(Role::Staff);
    $product = Product::factory()->priced(100)->create();

    Livewire::test(EditProduct::class, ['record' => $product->id])->assertActionHidden(DeleteAction::class);

    signIn(Role::Owner);

    Livewire::test(EditProduct::class, ['record' => $product->id])->callAction(DeleteAction::class);

    $this->assertModelMissing($product);
});

it('does not overwrite stock that changed while the form was open', function () {
    signIn(Role::Owner);
    $variant = Product::factory()->priced(100, stock: 10)->create()->variants()->sole();
    $form = Livewire::test(EditProduct::class, ['record' => $variant->product_id]);
    $variant->update(['stock' => 7]);

    $form->call('save')->assertHasNoFormErrors();

    expect($variant->refresh()->stock)->toBe(7);
});

it('rejects a stock edit based on an out-of-date figure', function () {
    signIn(Role::Owner);
    $variant = Product::factory()->priced(100, stock: 10)->create()->variants()->sole();
    $form = Livewire::test(EditProduct::class, ['record' => $variant->product_id]);
    $variant->update(['stock' => 7]);

    $form->set("data.variants.record-{$variant->id}.stock", 12)
        ->call('save')
        ->assertHasFormErrors(["variants.record-{$variant->id}.stock"]);

    expect($variant->refresh()->stock)->toBe(7);
});
