<div class="space-y-6">
    <h1 class="text-2xl font-semibold">Checkout</h1>

    @error('order')
        <p role="alert" class="rounded-control bg-danger/10 p-3 text-sm text-danger">{{ $message }}</p>
    @enderror

    @if ($items->isEmpty())
        <x-ui.empty-state title="Your cart is empty" message="Add something before checking out.">
            <x-ui.button :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
        </x-ui.empty-state>
    @else
        <form wire:submit="placeOrder" class="grid gap-8 lg:grid-cols-[1fr_22rem]" novalidate>
            <div class="space-y-4">
                <x-ui.input name="name" label="Full name" autocomplete="name" wire:model="name" />
                <x-ui.input name="phone" label="M-Pesa phone number" type="tel" inputmode="tel" autocomplete="tel" hint="For example 0712 345 678" wire:model="phone" />
                <x-ui.input name="email" label="Email (optional)" type="email" autocomplete="email" wire:model="email" />
                <x-ui.select name="zoneId" label="Delivery zone" placeholder="Choose a zone" :selected="$zoneId" wire:model.live="zoneId"
                    :options="$zones->mapWithKeys(fn ($option) => [$option->id => $option->name.' - '.$option->fee->format()])->all()" />
                <x-ui.input name="address" label="Delivery address" autocomplete="street-address" hint="Building, street and area" wire:model="address" />
                <x-ui.input name="note" label="Delivery note (optional)" wire:model="note" />
            </div>

            <section aria-labelledby="summary-heading" class="h-fit space-y-3 rounded-card border border-line p-5">
                <h2 id="summary-heading" class="text-lg font-semibold">Order summary</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ($items as $item)
                        <li wire:key="summary-{{ $item->variant_id }}" class="flex justify-between gap-3">
                            <span>{{ $item->qty }} &times; {{ $item->variant->product->name }}
                                @if ($item->variant->getAttribute('attributes')) ({{ $item->variant->label() }}) @endif
                            </span>
                            <span class="shrink-0">{{ $item->variant->price->multiply($item->qty)->format() }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-1 border-t border-line pt-3 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $totals->subtotal->format() }}</dd></div>
                    <div class="flex justify-between"><dt>Delivery</dt><dd>{{ $zone ? $totals->deliveryFee->format() : 'Choose a zone' }}</dd></div>
                    <div class="flex justify-between pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $totals->total->format() }}</dd></div>
                    @if ($totals->tax->cents > 0)
                        <div class="flex justify-between text-ink-soft"><dt>Includes VAT</dt><dd>{{ $totals->tax->format() }}</dd></div>
                    @endif
                </dl>
                <x-ui.button type="submit" loading="placeOrder" class="w-full">{{ $zone ? 'Pay '.$totals->total->format() : 'Pay with M-Pesa' }}</x-ui.button>
                <p class="text-xs text-ink-soft">You will get an M-Pesa prompt on your phone.</p>
            </section>
        </form>
    @endif
</div>
