<?php

namespace Database\Seeders;

use App\Domain\Customers\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // A known password must never reach a live shop.
        if (! app()->isLocal()) {
            return;
        }

        $owner = User::query()->firstWhere('email', 'owner@example.com')
            ?? User::factory()->create(['name' => 'Shop Owner', 'email' => 'owner@example.com']);

        $owner->assignRole(Role::Owner);

        $this->call([CatalogSeeder::class, DeliveryZoneSeeder::class]);
    }
}
