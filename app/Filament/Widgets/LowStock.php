<?php

namespace App\Filament\Widgets;

use App\Domain\Catalog\ProductVariant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Low stock';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ProductVariant::query()
                ->with('product')
                // Signed, because the columns are unsigned and the difference must not wrap.
                ->whereRaw('cast(stock as signed) - cast(reserved as signed) <= ?', [(int) config('shop.low_stock_threshold')])
                ->orderByRaw('cast(stock as signed) - cast(reserved as signed)'))
            ->columns([
                TextColumn::make('product.name')->label('Product'),
                TextColumn::make('sku')->label('SKU'),
                TextColumn::make('available')->state(fn (ProductVariant $record): int => $record->available()),
                TextColumn::make('reserved')->label('Held by unpaid orders'),
            ])
            ->emptyStateHeading('Nothing is running low');
    }
}
