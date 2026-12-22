<?php

namespace App\Filament\Widgets;

use App\Domain\Customers\Role;
use App\Domain\Orders\SalesReport;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasRole(Role::Owner);
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $totals = SalesReport::between($this->pageFilters['from'] ?? null, $this->pageFilters['to'] ?? null)->totals();

        return [
            Stat::make('Sales', $totals['revenue']->format()),
            Stat::make('Paid orders', (string) $totals['orders']),
            Stat::make('Delivery fees', $totals['delivery']->format()),
            Stat::make('VAT included', $totals['tax']->format()),
        ];
    }
}
