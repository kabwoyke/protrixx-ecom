<?php

use App\Domain\Customers\Role;
use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\PaymentStatus;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Livewire\OrderPage;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    configureMpesa();
    $this->withoutVite();
});

it('shows the waiting screen, then offers a retry after a failure', function () {
    fakeDaraja();
    $order = pendingOrder();
    $page = Livewire::test(OrderPage::class, ['order' => $order])
        ->call('pay')
        ->assertSee('Check your phone')
        ->assertSeeHtml('wire:poll.3s');

    $order->payments()->sole()->update(['status' => PaymentStatus::Failed, 'result_code' => '1']);

    $page->call('$refresh')->assertSee('balance is not enough')->assertSee('Try again')->assertDontSeeHtml('wire:poll.3s');
});

it('lets only the owner resolve an order under review', function () {
    $this->seed(RoleSeeder::class);
    $order = pendingOrder();
    $order->update(['status' => OrderStatus::NeedsReview]);
    variantOf($order)->update(['reserved' => 0]);
    $accept = TestAction::make('accept')->table($order);

    $this->actingAs(tap(User::factory()->create())->assignRole(Role::Staff));
    Livewire::test(ListReviews::class)->assertCanSeeTableRecords([$order])->assertActionHidden($accept);

    $this->actingAs(tap(User::factory()->create())->assignRole(Role::Owner));
    Livewire::test(ListReviews::class)->callAction($accept);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)->and(variantOf($order)->stock)->toBe(3);
});

it('loads the payment screens for the team', function (string $path) {
    $this->seed(RoleSeeder::class);
    fakeDaraja();
    startedPayment();

    $this->actingAs(tap(User::factory()->create())->assignRole(Role::Staff))->get($path)->assertOk();
})->with(['/admin/payments', '/admin/payment-logs', '/admin/needs-review']);
