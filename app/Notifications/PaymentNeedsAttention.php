<?php

namespace App\Notifications;

use App\Domain\Customers\Role;
use App\Domain\Orders\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifier;

class PaymentNeedsAttention extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $orderNumber, public string $reason)
    {
        // Never send about a change that gets rolled back.
        $this->afterCommit();
    }

    /** Alerts every owner. */
    public static function send(Order $order, string $reason): void
    {
        Log::warning('Payment needs attention', ['order' => $order->number, 'reason' => $reason]);

        Notifier::send(
            User::query()->whereHas('roles', fn ($roles) => $roles->where('name', Role::Owner->value))->get(),
            new self($order->number, $reason),
        );
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->orderNumber} needs your attention")
            ->line($this->reason)
            ->action('Open the admin', url('/admin'));
    }
}
