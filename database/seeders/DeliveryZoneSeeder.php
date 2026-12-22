<?php

namespace Database\Seeders;

use App\Domain\Shipping\DeliveryZone;
use Illuminate\Database\Seeder;

/** Sample zones for local development. */
class DeliveryZoneSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Nairobi CBD' => 15_000, 'Greater Nairobi' => 30_000, 'Rest of Kenya' => 50_000] as $name => $fee) {
            DeliveryZone::query()->firstOrCreate(['name' => $name], ['fee' => $fee]);
        }
    }
}
