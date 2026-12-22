<?php

namespace App\Livewire;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\StartPayment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The customer's order, which is also the payment waiting screen. It only reads our database:
 * polling here never calls Safaricom. The unguessable token in the URL is what grants access.
 */
#[Layout('components.layouts.storefront', ['noindex' => true])]
#[Title('Your order')]
class OrderPage extends Component
{
    #[Locked]
    public int $orderId;

    public string $phone = '';

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
        $this->phone = '0'.substr($order->phone, 3);
    }

    public function pay(StartPayment $startPayment): void
    {
        $this->resetErrorBag();

        try {
            $startPayment->handle(Order::query()->findOrFail($this->orderId), $this->phone, request()->ip());
        } catch (PaymentException $e) {
            $this->addError('phone', $e->getMessage());
        }
    }

    public function render(): View
    {
        $order = Order::query()->with(['items', 'payments'])->findOrFail($this->orderId);
        $payment = $order->payments->sortByDesc('id')->first();

        return view('livewire.order-page', [
            'order' => $order,
            'payment' => $payment,
            'waiting' => $order->status === OrderStatus::PendingPayment && $payment && ! $payment->status->isFinal(),
        ]);
    }
}
