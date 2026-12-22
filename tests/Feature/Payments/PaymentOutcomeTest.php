<?php

use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\TransitionOrder;
use App\Domain\Payments\ConfirmPayment;
use App\Domain\Payments\PaymentLog;
use App\Domain\Payments\PaymentStatus;
use App\Models\User;
use App\Notifications\OrderStatusUpdated;
use App\Notifications\PaymentNeedsAttention;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    configureMpesa();
    Notification::fake();
    $this->seed(RoleSeeder::class);
    $this->owner = tap(User::factory()->create())->assignRole('owner');
});

function deliver(array $payload)
{
    return test()->postJson('/payments/callback/hidden-path', $payload);
}

it('marks the order paid and takes the stock when the query confirms it', function () {
    fakeDaraja('0');
    $payment = startedPayment();

    deliver(callbackPayload($payment))->assertOk()->assertExactJson(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);

    expect($payment->refresh()->only('status', 'mpesa_receipt'))->toBe(['status' => PaymentStatus::Success, 'mpesa_receipt' => 'TLK4ABC123'])
        ->and($payment->order->status)->toBe(OrderStatus::Paid)
        ->and(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 3, 'reserved' => 0]);
    Notification::assertNotSentTo($this->owner, PaymentNeedsAttention::class);
    Notification::assertSentTimes(OrderStatusUpdated::class, 1);
});

it('leaves the order unpaid and the stock held when the payment does not go through', function (int $code, PaymentStatus $status) {
    fakeDaraja((string) $code);
    $payment = startedPayment();

    deliver(callbackPayload($payment, $code));

    expect($payment->refresh()->status)->toBe($status)
        ->and($payment->order->status)->toBe(OrderStatus::PendingPayment)
        ->and(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 5, 'reserved' => 2]);
})->with([
    'customer cancels' => [1032, PaymentStatus::Failed],
    'insufficient funds' => [1, PaymentStatus::Failed],
    'timeout' => [1037, PaymentStatus::Timeout],
]);

it('keeps a payment pending when Safaricom does not know yet', function (?string $code) {
    fakeDaraja($code);
    $payment = startedPayment();

    app(ConfirmPayment::class)->handle($payment);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->order->status)->toBe(OrderStatus::PendingPayment);
})->with(['still processing' => [null], 'code 4999' => ['4999'], 'unheard-of code' => ['8888']]);

it('applies a repeated callback only once', function () {
    fakeDaraja('0');
    $payment = startedPayment();

    deliver(callbackPayload($payment));
    deliver(callbackPayload($payment));

    expect(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 3, 'reserved' => 0]);
    Notification::assertNotSentTo($this->owner, PaymentNeedsAttention::class);
    Notification::assertSentTimes(OrderStatusUpdated::class, 1);
});

it('does not trust a callback that claims success', function () {
    fakeDaraja('1032');
    $payment = startedPayment();

    deliver(callbackPayload($payment));

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($payment->mpesa_receipt)->toBeNull()
        ->and($payment->order->status)->toBe(OrderStatus::PendingPayment);
});

it('ignores a callback sent to the wrong secret', function (string $secret) {
    fakeDaraja('0');
    $payment = startedPayment();

    $this->postJson("/payments/callback/{$secret}", callbackPayload($payment))->assertNotFound();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and(PaymentLog::query()->where('direction', 'in')->count())->toBe(0);
})->with(['wrong', 'hidden-path-and-more']);

it('holds a wrong amount for review without holding stock', function () {
    fakeDaraja('0');
    $payment = startedPayment();

    deliver(callbackPayload($payment, amount: 1));

    expect($payment->order->status)->toBe(OrderStatus::NeedsReview)
        ->and(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 5, 'reserved' => 0]);
    Notification::assertSentTo($this->owner, PaymentNeedsAttention::class);
});

it('flags a wrong amount that arrives after the query already confirmed', function () {
    fakeDaraja('0');
    $payment = startedPayment();
    app(ConfirmPayment::class)->handle($payment);

    deliver(callbackPayload($payment, amount: 1));

    expect($payment->refresh()->mpesa_receipt)->toBe('TLK4ABC123');
    Notification::assertSentTo($this->owner, PaymentNeedsAttention::class);
});

it('honours a late success while the stock is still there', function () {
    fakeDaraja('0');
    $payment = startedPayment();
    app(TransitionOrder::class)->handle($payment->order, OrderStatus::Expired);

    deliver(callbackPayload($payment));

    expect($payment->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 3, 'reserved' => 0]);
});

it('sends a late success for sold stock to review', function () {
    fakeDaraja('0');
    $payment = startedPayment();
    app(TransitionOrder::class)->handle($payment->order, OrderStatus::Expired);
    variantOf($payment->order)->update(['stock' => 1]);

    deliver(callbackPayload($payment));

    expect($payment->order->refresh()->status)->toBe(OrderStatus::NeedsReview)
        ->and(variantOf($payment->order)->only('stock', 'reserved'))->toBe(['stock' => 1, 'reserved' => 0]);
    Notification::assertSentTo($this->owner, PaymentNeedsAttention::class);
});
