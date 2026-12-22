<?php

namespace App\Filament\Resources\Orders;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderItem;
use App\Domain\Orders\OrderStatus;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'number';

    public static function infolist(Schema $schema): Schema
    {
        $money = fn (string $name, string $label): TextEntry => TextEntry::make($name)
            ->label($label)
            ->state(fn (Order $record): string => $record->{$name}->format());

        return $schema->columns(1)->components([
            Section::make('Order')->columns(3)->schema([
                TextEntry::make('number'),
                TextEntry::make('status')->badge()->state(fn (Order $record): string => $record->status->label()),
                TextEntry::make('created_at')->label('Ordered')->dateTime(timezone: 'Africa/Nairobi'),
                TextEntry::make('customer_name')->label('Customer'),
                TextEntry::make('phone'),
                TextEntry::make('email')->placeholder('None'),
            ]),
            Section::make('Delivery')->columns(3)->schema([
                TextEntry::make('delivery_zone_name')->label('Zone'),
                TextEntry::make('delivery_address')->label('Address'),
                TextEntry::make('delivery_note')->label('Note')->placeholder('None'),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('name'),
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('qty')->label('Quantity'),
                    TextEntry::make('line')->state(fn (OrderItem $record): string => $record->lineTotal()->format()),
                ]),
            ]),
            Section::make('Totals')->columns(4)->schema([
                $money('subtotal', 'Subtotal'),
                $money('delivery_fee', 'Delivery'),
                $money('tax', 'VAT included'),
                $money('total', 'Total'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable(),
                TextColumn::make('created_at')->label('Ordered')->dateTime(timezone: 'Africa/Nairobi')->sortable(),
                TextColumn::make('customer_name')->label('Customer')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('total')->state(fn (Order $record): string => $record->total->format()),
                TextColumn::make('status')->badge()->state(fn (Order $record): string => $record->status->label()),
            ])
            ->filters([
                SelectFilter::make('status')->multiple()->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status) => [$status->value => $status->label()])->all()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
