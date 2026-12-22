<?php

namespace App\Filament\Resources\Payments;

use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentStatus;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('order.number')->label('Order'),
            TextEntry::make('status')->badge()->state(fn (Payment $record): string => $record->status->value),
            TextEntry::make('amount')->state(fn (Payment $record): string => $record->amount->format()),
            TextEntry::make('phone'),
            TextEntry::make('mpesa_receipt')->label('M-Pesa receipt')->placeholder('None'),
            TextEntry::make('checkout_request_id')->label('Checkout request')->placeholder('None'),
            TextEntry::make('result_code')->placeholder('None'),
            TextEntry::make('result_desc')->label('Result')->placeholder('None'),
            TextEntry::make('created_at')->dateTime(timezone: 'Africa/Nairobi'),
            TextEntry::make('updated_at')->dateTime(timezone: 'Africa/Nairobi'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('order'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime(timezone: 'Africa/Nairobi')->sortable(),
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('amount')->state(fn (Payment $record): string => $record->amount->format()),
                TextColumn::make('status')->badge()->state(fn (Payment $record): string => $record->status->value),
                TextColumn::make('mpesa_receipt')->label('Receipt')->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $status) => [$status->value => ucfirst($status->value)])->all()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPayments::route('/')];
    }
}
