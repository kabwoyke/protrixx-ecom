<div>
    <button type="button" class="relative flex min-h-11 items-center gap-2 rounded-control px-3 text-sm font-semibold hover:bg-muted" x-data x-on:click="$dispatch('open-dialog', 'cart')">
        Cart
        <x-ui.badge tone="brand">{{ $count }}<span class="sr-only"> items</span></x-ui.badge>
    </button>

    <x-ui.drawer name="cart" title="Your cart">
        @if ($problem)
            <p role="alert" class="mb-4 rounded-control bg-danger/10 p-3 text-sm text-danger">{{ $problem }}</p>
        @endif

        @if ($items->isEmpty())
            <x-ui.empty-state title="Your cart is empty" message="Items you add will show up here.">
                <x-ui.button :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($items as $item)
                    @php($product = $item->variant->product)
                    <li wire:key="line-{{ $item->variant_id }}" class="flex gap-3 py-4">
                        <div class="aspect-4/5 w-16 shrink-0 overflow-hidden rounded-control bg-muted">
                            @if ($photo = $product->getFirstMediaUrl('images', 'card'))
                                <img src="{{ $photo }}" alt="" loading="lazy" class="size-full object-cover">
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <p class="text-sm font-medium">{{ $product->name }}
                                @if ($item->variant->getAttribute('attributes')) <span class="text-ink-soft">({{ $item->variant->label() }})</span> @endif
                            </p>
                            <x-ui.price :amount="$item->variant->price->multiply($item->qty)" class="text-sm" />
                            @if ($item->variant->available() < $item->qty)
                                <p class="text-sm text-danger">{{ $item->variant->available() === 0 ? 'Sold out' : "Only {$item->variant->available()} left" }}</p>
                            @endif
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.quantity-stepper
                                    :value="$item->qty"
                                    :max="max(1, min($item->variant->available(), config('shop.max_line_quantity')))"
                                    label="Quantity of {{ $product->name }}"
                                    wire:model.live="quantities.{{ $item->variant_id }}"
                                />
                                <x-ui.button variant="ghost" wire:click="remove({{ $item->variant_id }})" loading="remove({{ $item->variant_id }})">Remove</x-ui.button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="space-y-2 border-t border-line pt-4">
                <p class="flex justify-between font-semibold"><span>Subtotal</span><span>{{ $subtotal->format() }}</span></p>
                @if ($deliveryFrom)
                    <p class="text-sm text-ink-soft">Delivery from {{ $deliveryFrom->format() }}, chosen at checkout.</p>
                @endif
                <x-ui.button :href="route('checkout')" class="w-full">Checkout</x-ui.button>
            </div>
        @endif
    </x-ui.drawer>
</div>
