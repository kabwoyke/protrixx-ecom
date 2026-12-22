<?php

use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\ConfirmPayment;
use App\Domain\Payments\PaymentStatus;
use App\Domain\Payments\StartPayment;
use App\Models\User;
use App\Notifications\PaymentNeedsAttention;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    configureMpesa();
    Notification::fake();
    $this->seed(RoleSeeder::class);
    $this->owner = tap(User::factory()->create())->assignRole('owner');
});

it('alerts the owner when money is reported for a payment already closed as unpaid', function () {
    fakeDaraja('1037');
    $payment = startedPayment();
    app(ConfirmPayment::class)->handle($payment);

    $this->postJson('/payments/callback/hidden-path', callbackPayload($payment))->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Timeout)
        ->and($payment->order->status)->toBe(OrderStatus::PendingPayment);
    Notification::assertSentTo($this->owner, PaymentNeedsAttention::class);
});

it('alerts the owner when a success callback matches no payment', function () {
    fakeDaraja();
    $payment = startedPayment();
    $payload = callbackPayload($payment);
    $payload['Body']['stkCallback']['CheckoutRequestID'] = 'ws_unknown';

    // The test queue runs the job once, which stands in for its last attempt.
    config(['mpesa.unmatched_attempts' => 1]);
    $this->postJson('/payments/callback/hidden-path', $payload)->assertOk();

    Notification::assertSentTo($this->owner, PaymentNeedsAttention::class);
});

it('keeps a payment open when Daraja fails without saying why', function () {
    Http::fake([
        '*/oauth/*' => Http::response(['access_token' => 't', 'expires_in' => '3599']),
        '*/stkpush/*' => Http::response('Gateway Timeout', 504),
    ]);
    $order = pendingOrder();

    expect(fn () => startedPayment($order))->toThrow(Exception::class);

    // The prompt may be on the phone already, so a second one must not be sent.
    expect($order->payments()->sole()->status)->toBe(PaymentStatus::Initiated);
});

it('fetches a new token after Daraja rejects the cached one', function () {
    Http::fake([
        '*/oauth/*' => Http::sequence()
            ->push(['access_token' => 'stale', 'expires_in' => '3599'])
            ->push(['access_token' => 'fresh', 'expires_in' => '3599']),
        '*/stkpush/*' => Http::sequence()
            ->push(['errorCode' => '404.001.03', 'errorMessage' => 'Invalid Access Token'], 404)
            ->push(['CheckoutRequestID' => 'ws_1', 'ResponseCode' => '0']),
    ]);
    $order = pendingOrder();
    rescue(fn () => app(StartPayment::class)->handle($order, '0712345678'), report: false);

    startedPayment($order);

    expect($order->payments()->latest('id')->first()->status)->toBe(PaymentStatus::Pending);
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer fresh'));
});

it('asks less often about a payment that has been unknown for a while', function () {
    fakeDaraja(null);
    $payment = startedPayment();
    $this->travel(20)->minutes();
    $this->artisan('payments:reconcile');
    $this->travel(2)->minutes();

    $this->artisan('payments:reconcile');

    expect($payment->logs()->where('payload->endpoint', 'stkpushquery')->count())->toBe(1);
});
