<?php

namespace App\Notifications;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public OrderStatus $status) {}

    public static function covers(OrderStatus $status): bool
    {
        return self::headline($status) !== null;
    }

    /** @return list<string> */
    public function via(Order $order): array
    {
        return $order->email ? ['mail', SmsChannel::class] : [SmsChannel::class];
    }

    public function toMail(Order $order): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$order->number}: ".self::headline($this->status))
            ->greeting("Hello {$order->customer_name},")
            ->line('Your order '.self::headline($this->status).'.')
            ->line("Total: {$order->total->format()}")
            ->action('View your order', route('order', $order->access_token));
    }

    public function toSms(Order $order): string
    {
        return config('app.name').": order {$order->number} ".self::headline($this->status).'. '.route('order', $order->access_token);
    }

    private static function headline(OrderStatus $status): ?string
    {
        return match ($status) {
            OrderStatus::Paid => 'is paid and confirmed',
            OrderStatus::Shipped => 'is on its way',
            OrderStatus::Delivered => 'has been delivered',
            OrderStatus::Cancelled => 'has been cancelled',
            OrderStatus::Refunded => 'has been refunded',
            default => null,
        };
    }
}
