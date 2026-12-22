<?php

namespace App\Filament\Resources\Reviews;

use App\Domain\Customers\Role;
use App\Domain\Orders\InsufficientStock;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\TransitionOrder;
use App\Domain\Payments\PaymentStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Orders where money and goods do not add up and a person has to decide. */
class ReviewResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Needs review';

    protected static ?string $modelLabel = 'order to review';

    protected static ?string $pluralModelLabel = 'orders to review';

    protected static ?string $slug = 'needs-review';

    /** @return Builder<Order> */
    public static function getEloquentQuery(): Builder
    {
        return Order::query()->where(fn (Builder $query) => $query
            ->where('status', OrderStatus::NeedsReview)
            // Paid twice: the order is fine but a refund may be owed.
            ->orWhereHas('payments', fn (Builder $payments) => $payments->where('status', PaymentStatus::Success), '>', 1));
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('payments'))
            ->columns([
                TextColumn::make('number')->searchable(),
                TextColumn::make('customer_name')->label('Customer'),
                TextColumn::make('phone'),
                TextColumn::make('total')->state(fn (Order $record): string => $record->total->format()),
                TextColumn::make('status')->badge()->state(fn (Order $record): string => $record->status->label()),
                TextColumn::make('receipts')->state(fn (Order $record): string => $record->payments
                    ->where('status', PaymentStatus::Success)
                    ->map(fn ($payment) => ($payment->mpesa_receipt ?? 'no receipt').' ('.$payment->amount->format().' requested)')
                    ->implode(', ')),
                TextColumn::make('created_at')->label('Ordered')->dateTime(timezone: 'Africa/Nairobi'),
            ])
            ->recordActions([
                self::decision('accept', OrderStatus::Paid, 'Accept as paid', 'Check the M-Pesa statement first. This takes the items out of stock.'),
                self::decision('cancel', OrderStatus::Cancelled, 'Cancel order', 'This does not send money back. Refund the customer from M-Pesa yourself.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListReviews::route('/')];
    }

    private static function decision(string $name, OrderStatus $to, string $label, string $warning): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($to === OrderStatus::Paid ? 'primary' : 'danger')
            ->requiresConfirmation()
            ->modalDescription($warning)
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::NeedsReview && auth()->user()->hasRole(Role::Owner))
            ->action(function (Order $record, TransitionOrder $transition) use ($to): void {
                try {
                    $transition->handle($record, $to);
                } catch (InsufficientStock $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }
}
