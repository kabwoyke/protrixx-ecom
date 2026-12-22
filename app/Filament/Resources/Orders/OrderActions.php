<?php

namespace App\Filament\Resources\Orders;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\TransitionOrder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use LogicException;

class OrderActions
{
    /** @return list<Action> */
    public static function make(): array
    {
        return [
            self::move('process', OrderStatus::Processing, 'Start processing', 'advance'),
            self::move('ship', OrderStatus::Shipped, 'Mark shipped', 'advance'),
            self::move('deliver', OrderStatus::Delivered, 'Mark delivered', 'advance'),
            self::move('cancel', OrderStatus::Cancelled, 'Cancel', 'close')
                ->color('danger')
                ->modalDescription('This does not send money back, and stock already taken is not returned. Refund from M-Pesa and adjust stock yourself.'),
            self::move('refund', OrderStatus::Refunded, 'Mark refunded', 'close')
                ->color('danger')
                ->modalDescription('Records a refund you have already made in M-Pesa. It sends no money and returns no stock.'),
        ];
    }

    private static function move(string $name, OrderStatus $to, string $label, string $ability): Action
    {
        return Action::make($name)
            ->label($label)
            ->requiresConfirmation()
            // Orders under review are decided in their own queue.
            ->visible(fn (Order $record): bool => $record->status !== OrderStatus::NeedsReview && $record->status->canBecome($to))
            ->authorize(fn (Order $record): bool => auth()->user()->can($ability, $record))
            ->action(function (Order $record, TransitionOrder $transition) use ($to): void {
                try {
                    $transition->handle($record, $to);
                } catch (LogicException) {
                    Notification::make()->danger()->title('The order changed in the meantime. Reload and try again.')->send();
                }
            });
    }
}
