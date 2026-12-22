<?php

namespace App\Filament\Resources\PaymentLogs;

use App\Domain\Payments\PaymentLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

class PaymentLogResource extends Resource
{
    protected static ?string $model = PaymentLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextEntry::make('payload')
                ->state(fn (PaymentLog $record): string => (string) json_encode($record->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                ->extraAttributes(['class' => 'whitespace-pre-wrap font-mono break-all']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime(timezone: 'Africa/Nairobi'),
                TextColumn::make('direction')->badge(),
                TextColumn::make('payment_id')->label('Payment')->placeholder('Unmatched'),
                TextColumn::make('ip')->label('From'),
            ])
            // A callback that matches no payment can mean money arrived that no order knows about.
            ->filters([Filter::make('unmatched')->query(fn ($query) => $query->whereNull('payment_id'))])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPaymentLogs::route('/')];
    }
}
