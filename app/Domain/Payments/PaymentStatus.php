<?php

namespace App\Domain\Payments;

enum PaymentStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case Timeout = 'timeout';

    /** A final status is never changed again. */
    public function isFinal(): bool
    {
        return ! in_array($this, self::open(), true);
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Initiated, self::Pending];
    }
}
