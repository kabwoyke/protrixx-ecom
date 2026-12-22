<?php

namespace Database\Factories;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    /** One variant at the given price (in shillings) and stock. */
    public function priced(int $shillings, int $stock = 10): static
    {
        return $this->has(ProductVariant::factory()->state(['price' => $shillings * 100, 'stock' => $stock]), 'variants');
    }
}
