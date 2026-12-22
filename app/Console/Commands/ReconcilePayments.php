<?php

namespace App\Console\Commands;

use App\Domain\Payments\ConfirmPayment;
use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentStatus;
use Illuminate\Console\Command;
use Throwable;

/** Asks about payments whose callback has not settled them. */
class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Query the gateway for unresolved payments';

    public function handle(ConfirmPayment $confirm): int
    {
        // No request id means Safaricom never answered, so there is nothing to ask about.
        Payment::query()
            ->whereIn('status', PaymentStatus::open())
            ->whereNull('checkout_request_id')
            ->where('created_at', '<=', now()->subMinutes(5))
            ->update(['status' => PaymentStatus::Timeout, 'result_desc' => 'No answer from M-Pesa.']);

        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->where('updated_at', '<=', now()->subMinute())
            // Every minute while fresh, then every ten, so a stuck payment does not flood Daraja and the logs.
            ->where(fn ($query) => $query
                ->where('created_at', '>=', now()->subMinutes(10))
                ->orWhere('updated_at', '<=', now()->subMinutes(10)))
            // After a day, stop asking. It stays visible as pending in the admin.
            ->where('created_at', '>=', now()->subDay())
            ->orderBy('updated_at')
            ->limit(30)
            ->get()
            ->each(function (Payment $payment) use ($confirm): void {
                try {
                    $confirm->handle($payment);
                } catch (Throwable $e) {
                    report($e);
                }
            });

        return self::SUCCESS;
    }
}
