<?php

namespace App\Domain\Orders;

use App\Support\Money;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Money $unit_price
 * @property int $qty
 */
#[Fillable(['variant_id', 'name', 'sku', 'unit_price', 'qty'])]
class OrderItem extends Model
{
    public function lineTotal(): Money
    {
        return $this->unit_price->multiply($this->qty);
    }

    protected function casts(): array
    {
        return ['unit_price' => MoneyCast::class, 'qty' => 'integer'];
    }
}
