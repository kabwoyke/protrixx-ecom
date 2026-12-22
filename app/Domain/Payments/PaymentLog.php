<?php

namespace App\Domain\Payments;

use App\Policies\ReadOnlyPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The raw record of what was sent to and received from the gateway.
 *
 * @property array<string, mixed> $payload
 */
#[Fillable(['payment_id', 'direction', 'payload', 'ip'])]
#[UsePolicy(ReadOnlyPolicy::class)]
class PaymentLog extends Model
{
    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
