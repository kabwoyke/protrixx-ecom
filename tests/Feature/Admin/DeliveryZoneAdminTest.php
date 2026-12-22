<?php

use App\Domain\Customers\Role;
use App\Domain\Shipping\DeliveryZone;
use App\Filament\Resources\DeliveryZones\Pages\CreateDeliveryZone;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->withoutVite();
    $this->actingAs(tap(User::factory()->create())->assignRole(Role::Owner));
});

it('saves a fee typed in shillings as cents, including free delivery', function (string $typed, int $cents) {
    Livewire::test(CreateDeliveryZone::class)
        ->fillForm(['name' => 'Westlands', 'fee' => $typed])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DeliveryZone::query()->sole()->fee->cents)->toBe($cents);
})->with([['250.50', 25_050], ['0', 0]]);

it('rejects a fee that is not an amount', function () {
    Livewire::test(CreateDeliveryZone::class)
        ->fillForm(['name' => 'Westlands', 'fee' => '-10'])
        ->call('create')
        ->assertHasFormErrors(['fee']);

    expect(DeliveryZone::query()->count())->toBe(0);
});
