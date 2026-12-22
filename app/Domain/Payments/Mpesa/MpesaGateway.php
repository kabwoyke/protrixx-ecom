<?php

namespace App\Domain\Payments\Mpesa;

use App\Domain\Orders\Order;
use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\PaymentResult;
use App\Domain\Payments\PaymentStatus;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** M-Pesa Express (STK Push) through Safaricom's Daraja API. */
class MpesaGateway implements PaymentGateway
{
    /**
     * Result codes that end a payment. Any code not listed here is treated as unknown and asked about again,
     * because calling a payment failed when the money later arrives is the worse mistake.
     */
    private const FAILED = ['1', '1001', '1025', '1032', '2001', '9999'];

    private const TIMED_OUT = ['1019', '1037'];

    private const UNAVAILABLE = 'M-Pesa could not be reached. Please try again in a moment.';

    public function initiate(Order $order, string $phone): Payment
    {
        $this->assertConfigured();
        $phone = PhoneNumber::normalise($phone);
        $till = config('mpesa.type') === 'till';

        $body = [
            ...$this->credentials(),
            'TransactionType' => $till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'Amount' => $order->total->toWholeShillings(),
            'PartyA' => $phone,
            'PartyB' => $till ? config('mpesa.till_number') : config('mpesa.shortcode'),
            'PhoneNumber' => $phone,
            'CallBackURL' => rtrim((string) config('mpesa.callback_url'), '/').'/'.config('mpesa.callback_secret'),
            // Daraja allows 12 and 13 characters for these two.
            'AccountReference' => substr(str_replace('-', '', $order->number), 0, 12),
            'TransactionDesc' => 'Order payment',
        ];

        // Fetched before the payment exists, so bad credentials do not leave a half-made record.
        $request = $this->request();

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => 'mpesa',
            'amount' => $order->total,
            'phone' => $phone,
            'status' => PaymentStatus::Initiated,
        ]);

        // The password derives from the passkey and the callback URL holds the secret: neither is stored.
        $this->log($payment, ['endpoint' => 'stkpush', ...collect($body)->except(['Password', 'CallBackURL'])->all()]);

        try {
            $response = $request->post('/mpesa/stkpush/v1/processrequest', $body);
        } catch (ConnectionException) {
            // The prompt may or may not have gone out. It stays open until reconciliation gives up on it.
            Log::warning('STK Push got no answer', ['payment_id' => $payment->id]);

            throw new PaymentException('M-Pesa did not answer. If a prompt appears on your phone you may complete it, otherwise try again in a few minutes.');
        }

        $this->log($payment, ['endpoint' => 'stkpush', 'status' => $response->status(), 'response' => $response->json() ?? []]);
        $this->forgetRejectedToken($response);

        // A server error with no Daraja error code is like no answer: the prompt may have gone out.
        if ($response->serverError() && ! $response->json('errorCode')) {
            Log::warning('STK Push failed without an error code', ['payment_id' => $payment->id, 'status' => $response->status()]);

            throw new PaymentException('M-Pesa did not answer. If a prompt appears on your phone you may complete it, otherwise try again in a few minutes.');
        }

        if (! $response->successful() || (string) $response->json('ResponseCode') !== '0' || ! $response->json('CheckoutRequestID')) {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'result_code' => $this->short($response->json('errorCode') ?? $response->json('ResponseCode'), 20),
                'result_desc' => $this->short($response->json('errorMessage') ?? $response->json('ResponseDescription'), 255),
            ]);

            throw new PaymentException('M-Pesa did not accept the request. Check the phone number and try again.');
        }

        $payment->update([
            'status' => PaymentStatus::Pending,
            'merchant_request_id' => $response->json('MerchantRequestID'),
            'checkout_request_id' => $response->json('CheckoutRequestID'),
        ]);

        return $payment;
    }

    public function query(Payment $payment): PaymentResult
    {
        $unknown = new PaymentResult(PaymentStatus::Pending);

        if (! $payment->checkout_request_id) {
            return $unknown;
        }

        try {
            $response = $this->request()->post('/mpesa/stkpushquery/v1/query', [
                ...$this->credentials(),
                'CheckoutRequestID' => $payment->checkout_request_id,
            ]);
        } catch (ConnectionException|PaymentException) {
            return $unknown;
        }

        $this->log($payment, ['endpoint' => 'stkpushquery', 'status' => $response->status(), 'response' => $response->json() ?? []]);

        $this->forgetRejectedToken($response);

        // Daraja answers "still being processed" with an HTTP 500, so any error means unknown.
        if (! $response->successful() || $response->json('ResultCode') === null) {
            return $unknown;
        }

        $code = (string) $response->json('ResultCode');
        $status = match (true) {
            $code === '0' => PaymentStatus::Success,
            in_array($code, self::FAILED, true) => PaymentStatus::Failed,
            in_array($code, self::TIMED_OUT, true) => PaymentStatus::Timeout,
            default => PaymentStatus::Pending,
        };

        return new PaymentResult($status, $code, $this->short($response->json('ResultDesc'), 255));
    }

    private function assertConfigured(): void
    {
        $required = ['consumer_key', 'consumer_secret', 'shortcode', 'passkey', 'callback_url', 'callback_secret'];

        if (config('mpesa.type') === 'till') {
            $required[] = 'till_number';
        }

        foreach ($required as $key) {
            if (blank(config("mpesa.{$key}"))) {
                Log::error("M-Pesa is not configured: mpesa.{$key} is empty.");

                throw new PaymentException('Online payment is not set up yet.');
            }
        }
    }

    /** @return array{BusinessShortCode: string, Password: string, Timestamp: string} */
    private function credentials(): array
    {
        $timestamp = now('Africa/Nairobi')->format('YmdHis');

        return [
            'BusinessShortCode' => (string) config('mpesa.shortcode'),
            'Password' => base64_encode(config('mpesa.shortcode').config('mpesa.passkey').$timestamp),
            'Timestamp' => $timestamp,
        ];
    }

    private function request(): PendingRequest
    {
        return $this->client()->withToken($this->token());
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('mpesa.base_url'))->acceptJson()->connectTimeout(5)->timeout(15);
    }

    private function token(): string
    {
        $key = $this->tokenKey();

        if ($token = Cache::get($key)) {
            return $token;
        }

        try {
            $response = $this->client()
                ->withBasicAuth((string) config('mpesa.consumer_key'), (string) config('mpesa.consumer_secret'))
                ->get('/oauth/v1/generate', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException) {
            throw new PaymentException(self::UNAVAILABLE);
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! $token) {
            Log::error('M-Pesa refused to issue a token. Check the consumer key and secret.', ['status' => $response->status()]);

            throw new PaymentException(self::UNAVAILABLE);
        }

        Cache::put($key, $token, max(60, (int) $response->json('expires_in', 3600) - 60));

        return $token;
    }

    private function tokenKey(): string
    {
        return 'mpesa:token:'.sha1(config('mpesa.env').config('mpesa.consumer_key'));
    }

    /** Daraja can revoke a token early, so a rejection must not leave it cached for the rest of the hour. */
    private function forgetRejectedToken(Response $response): void
    {
        if ($response->status() === 401 || $response->json('errorCode') === '404.001.03') {
            Cache::forget($this->tokenKey());
        }
    }

    /** @param array<string, mixed> $payload */
    private function log(Payment $payment, array $payload): void
    {
        $payment->logs()->create(['direction' => 'out', 'payload' => $payload]);
    }

    private function short(mixed $text, int $length): ?string
    {
        return $text === null ? null : mb_substr((string) $text, 0, $length);
    }
}
