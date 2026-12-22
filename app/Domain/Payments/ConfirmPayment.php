<?php

namespace App\Domain\Payments;

use App\Domain\Orders\InsufficientStock;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\TransitionOrder;
use App\Notifications\PaymentNeedsAttention;
use Illuminate\Support\Facades\DB;

/**
 * The only place a payment's outcome is decided. The gateway's answer to a query is the authority;
 * a callback only supplies the receipt and the amount. Safe to run any number of times.
 */
class ConfirmPayment
{
    public function __construct(private PaymentGateway $gateway, private TransitionOrder $transition) {}

    public function handle(Payment $payment): PaymentStatus
    {
        $payment->refresh();

        // Asked before the transaction, so no row stays locked during a network call.
        $result = $payment->status->isFinal() ? null : $this->gateway->query($payment);

        return DB::transaction(function () use ($payment, $result): PaymentStatus {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $callback = $this->successCallback($payment);

            if ($payment->status->isFinal()) {
                $this->handleLateCallback($payment, $callback);

                return $payment->status;
            }

            if ($result === null || $result->status === PaymentStatus::Pending) {
                $payment->touch();

                return $payment->status;
            }

            $payment->fill([
                'status' => $result->status,
                'result_code' => $result->code,
                'result_desc' => $result->description,
            ])->save();

            if ($result->status === PaymentStatus::Success) {
                $this->settle($payment, $callback);
            }

            return $payment->status;
        }, attempts: 3);
    }

    private function settle(Payment $payment, ?CallbackData $callback): void
    {
        $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
        $problem = $this->recordReceipt($payment, $callback);

        if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Expired], true)) {
            if (! $problem) {
                try {
                    $this->transition->handle($order, OrderStatus::Paid);

                    return;
                } catch (InsufficientStock) {
                    $problem = 'Paid after the order expired, and the stock has since been sold.';
                }
            }

            $this->review($order, $problem);

            return;
        }

        if ($order->status === OrderStatus::Cancelled) {
            $this->review($order, 'Payment arrived for a cancelled order.');

            return;
        }

        // Already paid or under review: more money has arrived than the order needs.
        PaymentNeedsAttention::send($order->number, $problem ?? 'A second payment was received. Check whether a refund is due.');
    }

    /**
     * A final status never changes, but a callback arriving afterwards can still matter: a query may have
     * confirmed success before the receipt and amount arrived, or money may be reported for a closed payment.
     */
    private function handleLateCallback(Payment $payment, ?CallbackData $callback): void
    {
        if ($payment->status !== PaymentStatus::Success) {
            if ($callback) {
                $order = Order::query()->findOrFail($payment->order_id);
                PaymentNeedsAttention::send($order->number, "M-Pesa reported a payment that we had closed as {$payment->status->value}. Check the statement.");
            }

            return;
        }

        if ($payment->mpesa_receipt || ! $callback?->receipt) {
            return;
        }

        if ($problem = $this->recordReceipt($payment, $callback)) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            // Stock has already been taken for this order, so only alert.
            PaymentNeedsAttention::send($order->number, $problem);
        }
    }

    /** Stores the receipt and reports anything about the callback that does not add up. */
    private function recordReceipt(Payment $payment, ?CallbackData $callback): ?string
    {
        if (! $callback) {
            return null;
        }

        if ($callback->receipt) {
            if (Payment::query()->whereKeyNot($payment->id)->where('mpesa_receipt', $callback->receipt)->exists()) {
                return 'The M-Pesa receipt is already recorded against another payment.';
            }

            $payment->update(['mpesa_receipt' => $callback->receipt]);
        }

        if ($callback->amountCents !== null && $callback->amountCents !== $payment->amount->cents) {
            return 'The amount paid does not match the amount requested.';
        }

        return null;
    }

    private function review(Order $order, string $reason): void
    {
        $this->transition->handle($order, OrderStatus::NeedsReview);
        PaymentNeedsAttention::send($order->number, $reason);
    }

    private function successCallback(Payment $payment): ?CallbackData
    {
        return $payment->logs()
            ->where('direction', 'in')
            ->latest('id')
            ->get()
            ->map(fn (PaymentLog $log) => CallbackData::from($log->payload))
            ->first(fn (?CallbackData $data) => $data?->resultCode === '0');
    }
}
