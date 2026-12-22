<?php

namespace Database\Factories;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'price' => fake()->numberBetween(100, 10_000) * 100,
            'stock' => 10,
        ];
    }
}
