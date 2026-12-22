<?php

namespace App\Domain\Payments;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/** Sends one payment prompt for an order, and never a second while the first is unresolved. */
class StartPayment
{
    public function __construct(private PaymentGateway $gateway) {}

    public function handle(Order $order, string $phone, ?string $ip = null): Payment
    {
        $phone = PhoneNumber::tryNormalise($phone)
            ?? throw new PaymentException('Enter a valid M-Pesa phone number.');

        try {
            return Cache::lock("payment:order:{$order->id}", 90)->block(1, fn () => $this->start($order->refresh(), $phone, $ip));
        } catch (LockTimeoutException) {
            throw new PaymentException('A payment request is already being sent.');
        }
    }

    private function start(Order $order, string $phone, ?string $ip): Payment
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            throw new PaymentException('This order can no longer be paid.');
        }

        if ($order->payments()->whereIn('status', PaymentStatus::open())->exists()) {
            throw new PaymentException('We are still waiting for your last payment request.');
        }

        $keys = array_filter(["stk:phone:{$phone}", $ip ? "stk:ip:{$ip}" : null]);

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, (int) config('mpesa.attempts_per_minute'))) {
                throw new PaymentException('Too many payment requests. Wait '.RateLimiter::availableIn($key).' seconds.');
            }
        }

        foreach ($keys as $key) {
            RateLimiter::hit($key);
        }

        return $this->gateway->initiate($order, $phone);
    }
}
