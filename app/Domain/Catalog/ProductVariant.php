<?php

namespace App\Domain\Catalog;

use App\Support\Money;
use App\Support\MoneyCast;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Money $price
 * @property int $stock
 * @property int $reserved
 */
// `reserved` is deliberately not fillable: only order actions may change it.
#[Fillable(['product_id', 'sku', 'price', 'stock', 'attributes'])]
#[UseFactory(ProductVariantFactory::class)]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['stock' => 0, 'reserved' => 0];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Units a new order may take. */
    public function available(): int
    {
        return max(0, $this->stock - $this->reserved);
    }

    /** "Red / M", or the SKU when the variant has no options. */
    public function label(): string
    {
        // getAttribute(), because $this->attributes is Eloquent's own raw data.
        $options = array_filter((array) $this->getAttribute('attributes'));

        return $options === [] ? $this->sku : implode(' / ', $options);
    }

    protected function casts(): array
    {
        return [
            'price' => MoneyCast::class,
            'stock' => 'integer',
            'reserved' => 'integer',
            'attributes' => 'array',
        ];
    }
}
