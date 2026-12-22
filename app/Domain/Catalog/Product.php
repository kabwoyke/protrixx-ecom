<?php

namespace App\Domain\Catalog;

use App\Policies\CatalogPolicy;
use App\Support\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['name', 'slug', 'description', 'is_active', 'is_featured'])]
#[UseFactory(ProductFactory::class)]
#[UsePolicy(CatalogPolicy::class)]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, InteractsWithMedia;

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    /**
     * What shoppers may see. Every query on the storefront starts here.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_active', true)->whereHas('variants');
    }

    /**
     * Everything a product card needs, in a fixed number of queries.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function forCards(Builder $query): void
    {
        $query->with(['variants', 'media']);
    }

    public function lowestPrice(): Money
    {
        return Money::cents((int) $this->variants->min(fn (ProductVariant $variant) => $variant->price->cents));
    }

    public function hasPriceRange(): bool
    {
        return $this->variants->unique(fn (ProductVariant $variant) => $variant->price->cents)->count() > 1;
    }

    public function isSoldOut(): bool
    {
        return $this->variants->every(fn (ProductVariant $variant) => $variant->available() === 0);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Converted during the upload so a new product looks right without a running worker.
        $this->addMediaConversion('card')->withResponsiveImages()->nonQueued()->fit(Fit::Crop, 800, 1000)->format('webp');
        $this->addMediaConversion('large')->withResponsiveImages()->nonQueued()->fit(Fit::Max, 1600, 2000)->format('webp');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_featured' => 'boolean'];
    }
}
