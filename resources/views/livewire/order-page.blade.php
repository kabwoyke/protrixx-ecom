@php
    use App\Domain\Orders\OrderStatus;
    use App\Domain\Payments\PaymentStatus;
@endphp
<div class="mx-auto max-w-xl space-y-6" @if ($waiting) wire:poll.3s @endif>
    <h1 class="text-2xl font-semibold">Order {{ $order->number }}</h1>

    @if (session('payment_error') && ! $waiting)
        <p role="alert" class="rounded-control bg-danger/10 p-3 text-sm text-danger">{{ session('payment_error') }}</p>
    @endif

    <div role="status" aria-live="polite">
        @if ($waiting)
            <section wire:key="waiting-{{ $payment->id }}" class="space-y-3 rounded-card border border-line p-5">
                <h2 class="text-lg font-semibold">Check your phone</h2>
                <ol class="list-decimal space-y-1 pl-5 text-sm">
                    <li>An M-Pesa prompt has been sent to {{ '0'.substr($payment->phone, 3) }}.</li>
                    <li>Enter your M-Pesa PIN to pay {{ $payment->amount->format() }}.</li>
                    <li>Stay on this page. It updates by itself.</li>
                </ol>
                <p class="text-sm text-ink-soft" wire:ignore x-data="{ left: {{ max(0, 60 - (int) $payment->created_at->diffInSeconds(now())) }} }" x-init="setInterval(() => left > 0 && left--, 1000)">
                    <span x-show="left > 0">Waiting <span x-text="left"></span>s</span>
                    <span x-show="left === 0" x-cloak>This is taking longer than usual. If you have paid, there is no need to pay again.</span>
                </p>
            </section>
        @elseif ($order->status === OrderStatus::PendingPayment)
            @if ($payment && $payment->status !== PaymentStatus::Success)
                <div class="rounded-card bg-danger/10 p-5 text-danger">
                    <h2 class="font-semibold">Payment not completed</h2>
                    <p class="text-sm">
                        {{ match ($payment->result_code) {
                            '1' => 'Your M-Pesa balance is not enough for this payment.',
                            '1032' => 'The request was cancelled on your phone.',
                            '2001' => 'The M-Pesa PIN was not correct.',
                            '1037', '1019' => 'The request timed out before a PIN was entered.',
                            default => 'M-Pesa could not complete the payment.',
                        } }}
                    </p>
                </div>
            @endif
        @elseif ($order->status === OrderStatus::Expired)
            <x-ui.empty-state title="This order has expired" message="It was not paid in time, so the items were released. If money left your M-Pesa, keep the message: we will be in touch.">
                <x-ui.button :href="route('shop')">Shop again</x-ui.button>
            </x-ui.empty-state>
        @elseif ($order->status === OrderStatus::NeedsReview)
            <div class="rounded-card bg-accent/15 p-5">
                <h2 class="font-semibold">We are checking your payment</h2>
                <p class="text-sm">Something needs a person to look at it. Please do not pay again. We will contact you.</p>
            </div>
        @elseif ($order->status === OrderStatus::Cancelled || $order->status === OrderStatus::Refunded)
            <p><x-ui.badge>{{ $order->status->label() }}</x-ui.badge></p>
        @else
            <div class="rounded-card bg-success/10 p-5 text-success">
                <h2 class="font-semibold">Payment received. Thank you!</h2>
                @if ($receipt = $order->payments->firstWhere('mpesa_receipt', '!=', null)?->mpesa_receipt)
                    <p class="text-sm">M-Pesa receipt {{ $receipt }}</p>
                @endif
            </div>
        @endif
    </div>

    @if (in_array($order->status, OrderStatus::standingSales(), true))
        <x-ui.order-timeline :steps="['Paid', 'Processing', 'Shipped', 'Delivered']" :current="array_search($order->status, OrderStatus::standingSales(), true)" />
    @endif

    @if (in_array($order->status, [...OrderStatus::standingSales(), OrderStatus::Refunded], true))
        <x-ui.button variant="secondary" :href="route('receipt', $order->access_token)">View receipt</x-ui.button>
    @endif

    @if ($order->status === OrderStatus::PendingPayment && ! $waiting)
        <form wire:submit="pay" class="space-y-3" novalidate>
            <x-ui.input name="phone" label="M-Pesa phone number" type="tel" inputmode="tel" hint="For example 0712 345 678" wire:model="phone" />
            <x-ui.button type="submit" loading="pay" class="w-full">{{ $payment ? 'Try again' : 'Pay' }} {{ $order->total->format() }}</x-ui.button>
        </form>
    @endif

    <ul class="divide-y divide-line rounded-card border border-line px-5">
        @foreach ($order->items as $item)
            <li class="flex justify-between gap-3 py-3 text-sm">
                <span>{{ $item->qty }} &times; {{ $item->name }}</span>
                <span class="shrink-0">{{ $item->lineTotal()->format() }}</span>
            </li>
        @endforeach
    </ul>

    <dl class="space-y-1 text-sm">
        <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $order->subtotal->format() }}</dd></div>
        <div class="flex justify-between"><dt>Delivery ({{ $order->delivery_zone_name }})</dt><dd>{{ $order->delivery_fee->format() }}</dd></div>
        <div class="flex justify-between text-base font-semibold"><dt>Total</dt><dd>{{ $order->total->format() }}</dd></div>
    </dl>

    <p class="text-sm text-ink-soft">Delivering to {{ $order->customer_name }}, {{ $order->delivery_address }}.</p>
</div>
