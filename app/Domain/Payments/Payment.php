<?php

namespace App\Domain\Payments;

use App\Domain\Orders\Order;
use App\Policies\ReadOnlyPolicy;
use App\Support\Money;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PaymentStatus $status
 * @property Money $amount
 */
#[Fillable(['order_id', 'gateway', 'amount', 'phone', 'status', 'merchant_request_id', 'checkout_request_id', 'mpesa_receipt', 'result_code', 'result_desc'])]
#[UsePolicy(ReadOnlyPolicy::class)]
class Payment extends Model
{
    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<PaymentLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'amount' => MoneyCast::class];
    }
}
