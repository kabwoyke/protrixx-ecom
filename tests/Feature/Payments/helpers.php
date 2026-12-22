<?php

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\Payment;
use App\Domain\Payments\StartPayment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function configureMpesa(): void
{
    config([
        'mpesa.consumer_key' => 'key', 'mpesa.consumer_secret' => 'secret', 'mpesa.shortcode' => '174379',
        'mpesa.passkey' => 'passkey', 'mpesa.type' => 'paybill', 'mpesa.till_number' => null,
        'mpesa.callback_url' => 'https://shop.test/payments/callback', 'mpesa.callback_secret' => 'hidden-path',
    ]);
}

/**
 * @param  string|null  $queryCode  ResultCode returned by STK Query; null means "still processing".
 */
function fakeDaraja(?string $queryCode = '0'): void
{
    Http::fake([
        '*/oauth/v1/generate*' => Http::response(['access_token' => 'token-123', 'expires_in' => '3599']),
        '*/stkpush/v1/processrequest' => fn () => Http::response([
            'MerchantRequestID' => 'm-1', 'CheckoutRequestID' => 'ws_'.Str::random(10), 'ResponseCode' => '0',
        ]),
        '*/stkpushquery/v1/query' => $queryCode === null
            ? Http::response(['errorCode' => '500.001.1001', 'errorMessage' => 'The transaction is being processed'], 500)
            : Http::response(['ResponseCode' => '0', 'ResultCode' => $queryCode, 'ResultDesc' => "code {$queryCode}"]),
    ]);
}

/** An unpaid order for two units of a variant that had five in stock. */
function pendingOrder(): Order
{
    $variant = Product::factory()->priced(500, stock: 5)->create()->variants()->sole();
    $variant->increment('reserved', 2);

    $order = Order::query()->create([
        'number' => '261222-'.Str::upper(Str::random(6)), 'customer_name' => 'Asha', 'phone' => '254712345678',
        'status' => OrderStatus::PendingPayment, 'delivery_zone_name' => 'CBD', 'delivery_address' => 'Moi Avenue',
        'subtotal' => 100_000, 'delivery_fee' => 0, 'total' => 100_000, 'access_token' => Str::random(40),
    ]);
    $order->items()->create(['variant_id' => $variant->id, 'name' => 'Thing', 'sku' => $variant->sku, 'unit_price' => 50_000, 'qty' => 2]);

    return $order;
}

function startedPayment(?Order $order = null): Payment
{
    return app(StartPayment::class)->handle($order ?? pendingOrder(), '0712345678');
}

function variantOf(Order $order): ProductVariant
{
    return ProductVariant::query()->findOrFail($order->items()->sole()->variant_id);
}

/** @return array<string, mixed> */
function callbackPayload(Payment $payment, int $code = 0, int|float $amount = 1000, string $receipt = 'TLK4ABC123'): array
{
    $callback = [
        'MerchantRequestID' => 'm-1', 'CheckoutRequestID' => $payment->checkout_request_id,
        'ResultCode' => $code, 'ResultDesc' => 'from callback',
    ];

    if ($code === 0) {
        $callback['CallbackMetadata'] = ['Item' => [
            ['Name' => 'Amount', 'Value' => $amount],
            ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt],
            ['Name' => 'PhoneNumber', 'Value' => 254712345678],
        ]];
    }

    return ['Body' => ['stkCallback' => $callback]];
}
