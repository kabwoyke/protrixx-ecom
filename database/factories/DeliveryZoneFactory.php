<?php

namespace Database\Factories;

use App\Domain\Shipping\DeliveryZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeliveryZone> */
class DeliveryZoneFactory extends Factory
{
    protected $model = DeliveryZone::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->city(), 'fee' => 20_000, 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
