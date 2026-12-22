<?php

namespace App\Domain\Cart;

use App\Domain\Catalog\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $qty */
#[Fillable(['variant_id', 'qty'])]
class CartItem extends Model
{
    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    protected function casts(): array
    {
        return ['qty' => 'integer'];
    }
}
