<?php

use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\PaymentLog;
use App\Domain\Payments\PaymentStatus;
use App\Domain\Payments\StartPayment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => configureMpesa());

it('sends the STK Push Daraja expects', function (string $type, string $transaction, string $partyB) {
    config(['mpesa.type' => $type, 'mpesa.till_number' => '555111']);
    $this->travelTo('2026-01-01 00:30:00 UTC');
    fakeDaraja();

    startedPayment();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/stkpush/v1/processrequest')
        && $request['Timestamp'] === '20260101033000'
        && $request['Password'] === base64_encode('174379passkey20260101033000')
        && $request['TransactionType'] === $transaction
        && $request['PartyB'] === $partyB
        && $request['Amount'] === 1000
        && $request['PhoneNumber'] === '254712345678'
        && $request['CallBackURL'] === 'https://shop.test/payments/callback/hidden-path'
        && strlen($request['AccountReference']) <= 12);
})->with([
    'paybill' => ['paybill', 'CustomerPayBillOnline', '174379'],
    'till' => ['till', 'CustomerBuyGoodsOnline', '555111'],
]);

it('keeps the password, token and callback secret out of the logs', function () {
    fakeDaraja();

    startedPayment();

    expect(PaymentLog::query()->get()->toJson())
        ->not->toContain('Password')->not->toContain('token-123')->not->toContain('hidden-path');
});

it('reuses the access token', function () {
    fakeDaraja();

    startedPayment();
    startedPayment();

    Http::assertSentCount(3);
});

it('will not send a second prompt while one is unresolved', function () {
    fakeDaraja();
    $order = pendingOrder();
    startedPayment($order);

    expect(fn () => startedPayment($order))->toThrow(PaymentException::class, 'still waiting');

    expect($order->payments()->count())->toBe(1);
});

it('records a refused request so the customer can try again', function () {
    Http::fake([
        '*/oauth/*' => Http::response(['access_token' => 't', 'expires_in' => '3599']),
        '*/stkpush/*' => Http::response(['errorCode' => '400.002.02', 'errorMessage' => 'Bad Request'], 400),
    ]);
    $order = pendingOrder();

    expect(fn () => startedPayment($order))->toThrow(PaymentException::class);

    expect($order->payments()->sole()->status)->toBe(PaymentStatus::Failed);
});

it('keeps the payment open when Safaricom never answers', function () {
    Http::fake([
        '*/oauth/*' => Http::response(['access_token' => 't', 'expires_in' => '3599']),
        '*/stkpush/*' => Http::failedConnection(),
    ]);
    $order = pendingOrder();

    expect(fn () => startedPayment($order))->toThrow(PaymentException::class);

    expect($order->payments()->sole()->status)->toBe(PaymentStatus::Initiated);
});

it('limits prompts to one phone number', function () {
    config(['mpesa.attempts_per_minute' => 2]);
    fakeDaraja();

    startedPayment();
    startedPayment();

    expect(fn () => startedPayment())->toThrow(PaymentException::class, 'Too many');
});

it('refuses to charge when it cannot be done properly', function (Closure $spoil) {
    fakeDaraja();
    $order = pendingOrder();
    $spoil($order);

    expect(fn () => app(StartPayment::class)->handle($order, '0712345678'))->toThrow(PaymentException::class);

    Http::assertNothingSent();
})->with([
    'no callback secret' => [fn () => config(['mpesa.callback_secret' => ''])],
    'order expired' => [fn ($order) => $order->update(['status' => OrderStatus::Expired])],
]);
