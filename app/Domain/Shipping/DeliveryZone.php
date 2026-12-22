<?php

namespace App\Domain\Shipping;

use App\Policies\CatalogPolicy;
use App\Support\Money;
use App\Support\MoneyCast;
use Database\Factories\DeliveryZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @property Money $fee */
#[Fillable(['name', 'fee', 'is_active'])]
#[UseFactory(DeliveryZoneFactory::class)]
#[UsePolicy(CatalogPolicy::class)]
class DeliveryZone extends Model
{
    /** @use HasFactory<DeliveryZoneFactory> */
    use HasFactory;

    /** @param Builder<DeliveryZone> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return ['fee' => MoneyCast::class, 'is_active' => 'boolean'];
    }
}
