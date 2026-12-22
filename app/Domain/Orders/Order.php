<?php

namespace App\Domain\Orders;

use App\Domain\Payments\Payment;
use App\Policies\OrderPolicy;
use App\Support\Money;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

/**
 * @property OrderStatus $status
 * @property Money $subtotal
 * @property Money $delivery_fee
 * @property Money $discount
 * @property Money $tax
 * @property Money $total
 */
#[Fillable([
    'number', 'user_id', 'customer_name', 'phone', 'email', 'status', 'delivery_zone_id', 'delivery_zone_name',
    'delivery_address', 'delivery_note', 'subtotal', 'delivery_fee', 'discount', 'tax', 'total', 'access_token',
])]
#[Hidden(['access_token'])]
#[UsePolicy(OrderPolicy::class)]
class Order extends Model
{
    use Notifiable;

    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }

    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => MoneyCast::class,
            'delivery_fee' => MoneyCast::class,
            'discount' => MoneyCast::class,
            'tax' => MoneyCast::class,
            'total' => MoneyCast::class,
        ];
    }
}
