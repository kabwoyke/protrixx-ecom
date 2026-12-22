<?php

namespace Database\Seeders;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Sample products for local development. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Bags' => ['Canvas Tote' => 1250, 'Leather Satchel' => 6500, 'Travel Duffel' => 4200],
            'Clothing' => ['Cotton T-Shirt' => 900, 'Denim Jacket' => 3800, 'Hooded Sweatshirt' => 2400],
            'Home' => ['Ceramic Mug' => 650, 'Woven Basket' => 1800, 'Throw Blanket' => 2950],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::query()->firstOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);

            foreach ($products as $name => $shillings) {
                $product = Product::query()->firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'description' => "Sample {$name}.", 'is_featured' => $shillings > 3000],
                );

                if ($product->wasRecentlyCreated) {
                    $sizes = $categoryName === 'Clothing' ? ['S', 'M', 'L'] : [null];

                    foreach ($sizes as $size) {
                        $product->variants()->create([
                            'sku' => strtoupper(Str::slug($name.($size ? " {$size}" : ''))),
                            'price' => $shillings * 100,
                            'stock' => $size === 'L' ? 0 : 8,
                            'attributes' => $size ? ['Size' => $size] : null,
                        ]);
                    }

                    $category->products()->attach($product);
                }
            }
        }
    }
}
