<?php

namespace App\Filament\Widgets;

use App\Domain\Customers\Role;
use App\Domain\Orders\SalesReport;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class TopProducts extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected static ?string $heading = 'Best sellers';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasRole(Role::Owner);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => collect(SalesReport::between($this->pageFilters['from'] ?? null, $this->pageFilters['to'] ?? null)->topProducts())
                ->map(fn (array $row) => [...$row, 'revenue' => $row['revenue']->format()])
                ->all())
            ->columns([
                TextColumn::make('name')->label('Product'),
                TextColumn::make('units'),
                TextColumn::make('revenue')->label('Sales'),
            ])
            ->paginated(false)
            ->emptyStateHeading('No sales in this period');
    }
}
