<x-layouts.storefront title="Your order" noindex>
    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Order {{ $order->number }}</h1>
            <p class="mt-2"><x-ui.badge tone="warning">{{ $order->status->label() }}</x-ui.badge></p>
            <p class="mt-3 text-ink-soft">We have your order and are holding the items. Online payment is not available yet.</p>
        </div>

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
</x-layouts.storefront>
