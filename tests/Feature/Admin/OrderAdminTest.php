<?php

use App\Domain\Customers\Role;
use App\Domain\Orders\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Widgets\LowStock;
use App\Filament\Widgets\SalesStats;
use App\Filament\Widgets\TopProducts;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->withoutVite();
});

function actingWithRole(Role $role): void
{
    test()->actingAs(tap(User::factory()->create())->assignRole($role));
}

it('lets staff pack and ship but not cancel', function () {
    actingWithRole(Role::Staff);
    $order = pendingOrder();
    $order->update(['status' => OrderStatus::Paid]);

    Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->assertActionHidden('cancel')
        ->assertActionHidden('refund')
        ->assertActionHidden('ship')
        ->callAction('process')
        ->callAction('ship');

    expect($order->refresh()->status)->toBe(OrderStatus::Shipped);
});

it('releases the held stock when the owner cancels an unpaid order', function () {
    actingWithRole(Role::Owner);
    $order = pendingOrder();

    Livewire::test(ViewOrder::class, ['record' => $order->id])->callAction('cancel');

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)->and(variantOf($order)->reserved)->toBe(0);
});

it('shows sales to the owner only', function () {
    actingWithRole(Role::Staff);
    expect([SalesStats::canView(), TopProducts::canView()])->toBe([false, false]);
    Livewire::test(Dashboard::class)->assertActionHidden('export');

    actingWithRole(Role::Owner);
    expect([SalesStats::canView(), TopProducts::canView()])->toBe([true, true]);
    Livewire::test(Dashboard::class)->callAction('export')->assertFileDownloaded();
});

it('renders the dashboard widgets and order screens', function () {
    actingWithRole(Role::Owner);
    $order = pendingOrder();
    variantOf($order)->update(['stock' => 2]);

    Livewire::test(SalesStats::class)->assertSee('Paid orders');
    Livewire::test(TopProducts::class)->assertSee('No sales in this period');
    Livewire::test(LowStock::class)->assertSee(variantOf($order)->sku);
    $this->get('/admin')->assertOk();
    $this->get('/admin/orders')->assertOk()->assertSee($order->number);
    $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee('Moi Avenue');
});
