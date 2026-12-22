@php
    $payment = $order->payments->first(fn ($payment) => $payment->status === \App\Domain\Payments\PaymentStatus::Success);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="same-origin">
    <title>Receipt {{ $order->number }}</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    <main class="mx-auto max-w-xl space-y-6 p-6 text-sm">
        <header class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xl font-semibold">{{ config('app.name') }}</p>
                <h1>Receipt for order {{ $order->number }}</h1>
                @if ($order->status === \App\Domain\Orders\OrderStatus::Refunded)
                    <p class="font-semibold text-danger">Refunded</p>
                @endif
            </div>
            <x-ui.button variant="secondary" class="print:hidden" onclick="window.print()">Print</x-ui.button>
        </header>

        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
            <dt class="text-ink-soft">Customer</dt><dd>{{ $order->customer_name }}</dd>
            <dt class="text-ink-soft">Ordered</dt><dd>{{ $order->created_at->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</dd>
            @if ($payment)
                <dt class="text-ink-soft">Paid with</dt><dd>M-Pesa {{ $payment->mpesa_receipt }}</dd>
            @endif
        </dl>

        <table class="w-full">
            <thead class="border-b border-line text-left">
                <tr><th scope="col" class="py-2 font-medium">Item</th><th scope="col" class="py-2 text-right font-medium">Qty</th><th scope="col" class="py-2 text-right font-medium">Amount</th></tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-b border-line"><td class="py-2">{{ $item->name }}</td><td class="py-2 text-right">{{ $item->qty }}</td><td class="py-2 text-right">{{ $item->lineTotal()->format() }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <dl class="space-y-1">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $order->subtotal->format() }}</dd></div>
            <div class="flex justify-between"><dt>Delivery ({{ $order->delivery_zone_name }})</dt><dd>{{ $order->delivery_fee->format() }}</dd></div>
            <div class="flex justify-between text-base font-semibold"><dt>Total</dt><dd>{{ $order->total->format() }}</dd></div>
            @if ($order->tax->cents > 0)
                <div class="flex justify-between text-ink-soft"><dt>Includes VAT</dt><dd>{{ $order->tax->format() }}</dd></div>
            @endif
        </dl>
    </main>
</body>
</html>
