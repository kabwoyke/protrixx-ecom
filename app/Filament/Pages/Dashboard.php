<?php

namespace App\Filament\Pages;

use App\Domain\Customers\Role;
use App\Domain\Orders\SalesReport;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sales figures for the owner, and the low stock list for the whole team. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sales period')
                ->description('Defaults to the last 30 days.')
                ->columns(2)
                ->columnSpanFull()
                ->visible(fn (): bool => auth()->user()->hasRole(Role::Owner))
                ->schema([DatePicker::make('from'), DatePicker::make('to')]),
        ]);
    }

    /** @return list<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Download sales (CSV)')
                ->authorize(fn (): bool => auth()->user()->hasRole(Role::Owner))
                ->action(function (): StreamedResponse {
                    $report = SalesReport::between($this->filters['from'] ?? null, $this->filters['to'] ?? null);

                    return response()->streamDownload(function () use ($report): void {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Date', 'Orders', 'Sales (KES)'], escape: '');

                        foreach ($report->daily() as $row) {
                            fputcsv($out, [$row['day'], $row['orders'], sprintf('%.2f', $row['revenue']->cents / 100)], escape: '');
                        }

                        fclose($out);
                    }, "sales-{$report->from->toDateString()}-to-{$report->to->toDateString()}.csv", ['Content-Type' => 'text/csv']);
                }),
        ];
    }
}
