<?php

namespace App\Jobs;

use App\Domain\Payments\CallbackData;
use App\Domain\Payments\ConfirmPayment;
use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentLog;
use App\Notifications\PaymentNeedsAttention;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessStkCallback implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(public int $logId) {}

    public function handle(ConfirmPayment $confirm): void
    {
        $log = PaymentLog::query()->find($this->logId);
        $data = $log ? CallbackData::from($log->payload) : null;

        if (! $log || ! $data) {
            return;
        }

        $payment = Payment::query()->where('checkout_request_id', $data->checkoutRequestId)->first();

        if (! $payment) {
            // The callback can beat us to saving the request id, so try again before giving up.
            if ($this->attempts() < min($this->tries, (int) config('mpesa.unmatched_attempts'))) {
                $this->release(10);
            } elseif ($data->resultCode === '0') {
                PaymentNeedsAttention::send(null, "M-Pesa reported a payment that matches no order (payment log {$log->id}). Check the statement.");
            }

            return;
        }

        $log->update(['payment_id' => $payment->id]);

        if (! $confirm->handle($payment)->isFinal() && $this->attempts() < $this->tries) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 120);
        }
    }
}
