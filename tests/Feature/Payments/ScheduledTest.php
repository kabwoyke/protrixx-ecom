<?php

use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\PaymentStatus;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => configureMpesa());

it('settles a payment whose callback never came', function () {
    fakeDaraja('0');
    $payment = startedPayment();
    $this->travel(2)->minutes();

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Success)
        ->and($payment->order->status)->toBe(OrderStatus::Paid);
});

it('gives up on a prompt Safaricom never acknowledged', function () {
    Http::fake([
        '*/oauth/*' => Http::response(['access_token' => 't', 'expires_in' => '3599']),
        '*/stkpush/*' => Http::failedConnection(),
    ]);
    $order = pendingOrder();
    rescue(fn () => startedPayment($order), report: false);
    $this->travel(6)->minutes();

    $this->artisan('payments:reconcile');

    expect($order->payments()->sole()->status)->toBe(PaymentStatus::Timeout);
});

it('expires old unpaid orders and releases their stock', function () {
    $order = pendingOrder();
    $this->travel(31)->minutes();
    $fresh = pendingOrder();

    $this->artisan('orders:expire')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and(variantOf($order)->reserved)->toBe(0)
        ->and($fresh->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('does not expire an order whose customer has just been prompted', function () {
    fakeDaraja(null);
    $order = pendingOrder();
    $this->travel(31)->minutes();
    startedPayment($order);

    $this->artisan('orders:expire');

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});
