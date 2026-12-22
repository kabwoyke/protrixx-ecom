<?php

namespace App\Domain\Payments;

/** The fields we read from an STK callback. Treated as a claim to verify, not as fact. */
final readonly class CallbackData
{
    private function __construct(
        public string $checkoutRequestId,
        public string $resultCode,
        public ?int $amountCents,
        public ?string $receipt,
    ) {}

    /** @param array<string, mixed> $payload */
    public static function from(array $payload): ?self
    {
        $callback = data_get($payload, 'Body.stkCallback');
        $id = data_get($callback, 'CheckoutRequestID');

        if (! is_string($id) || $id === '' || ! is_scalar(data_get($callback, 'ResultCode'))) {
            return null;
        }

        $items = collect((array) data_get($callback, 'CallbackMetadata.Item'))->pluck('Value', 'Name');
        $amount = $items->get('Amount');
        $receipt = $items->get('MpesaReceiptNumber');

        return new self(
            $id,
            (string) data_get($callback, 'ResultCode'),
            is_numeric($amount) ? (int) round((float) $amount * 100) : null,
            is_string($receipt) && $receipt !== '' ? mb_substr($receipt, 0, 30) : null,
        );
    }
}
