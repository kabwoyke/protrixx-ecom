<div class="space-y-6 pb-20 md:pb-0">
    @php($crumbs = ['Home' => route('home'), 'Shop' => route('shop')]
        + ($category ? [$category->name => route('category', $category)] : [])
        + [$product->name => null])
    <x-ui.breadcrumbs :items="$crumbs" />

    <div class="grid gap-8 md:grid-cols-2">
        @php($photos = $product->getMedia('images'))
        <div x-data="{ active: 0 }" class="space-y-3">
            <div class="aspect-4/5 overflow-hidden rounded-card bg-muted">
                @forelse ($photos as $photo)
                    <img
                        src="{{ $photo->getUrl('large') }}"
                        srcset="{{ $photo->getSrcset('large') }}"
                        sizes="(min-width: 768px) 50vw, 100vw"
                        alt="{{ $product->name }}, photo {{ $loop->iteration }}"
                        class="size-full object-cover"
                        x-show="active === {{ $loop->index }}"
                        @unless ($loop->first) x-cloak loading="lazy" @endunless
                    >
                @empty
                    <div class="flex size-full items-center justify-center text-sm text-ink-soft">No photo</div>
                @endforelse
            </div>
            @if ($photos->count() > 1)
                <div class="flex gap-2 overflow-x-auto pb-1">
                    @foreach ($photos as $photo)
                        <button type="button" class="aspect-4/5 w-16 shrink-0 overflow-hidden rounded-control border-2" x-on:click="active = {{ $loop->index }}" x-bind:class="active === {{ $loop->index }} ? 'border-brand' : 'border-transparent'" x-bind:aria-pressed="active === {{ $loop->index }}" aria-label="Show photo {{ $loop->iteration }}">
                            <img src="{{ $photo->getUrl('card') }}" alt="" loading="lazy" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <h1 class="text-2xl font-semibold sm:text-3xl">{{ $product->name }}</h1>
            <x-ui.price :amount="$selected->price" class="text-xl" />

            <p role="status">
                @if ($selected->available() === 0)
                    <x-ui.badge tone="danger">Out of stock</x-ui.badge>
                @elseif ($selected->available() <= 5)
                    <x-ui.badge tone="warning">Only {{ $selected->available() }} left</x-ui.badge>
                @else
                    <x-ui.badge tone="success">In stock</x-ui.badge>
                @endif
            </p>

            @if ($product->variants->count() > 1)
                <fieldset>
                    <legend class="mb-2 text-sm font-medium">Choose an option</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($product->variants as $variant)
                            <label wire:key="variant-{{ $variant->id }}" @class([
                                'flex min-h-11 cursor-pointer items-center rounded-control border px-4 text-sm has-focus-visible:outline-2 has-focus-visible:outline-brand',
                                'border-brand bg-brand text-brand-contrast' => $variant->is($selected),
                                'border-ink-soft/50' => ! $variant->is($selected),
                                'line-through opacity-60' => $variant->available() === 0,
                            ])>
                                <input type="radio" name="variant" value="{{ $variant->id }}" class="sr-only" wire:model.live.number="variantId" @checked($variant->is($selected))>
                                {{ $variant->label() }}
                                @if ($variant->available() === 0) <span class="sr-only">(out of stock)</span> @endif
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @error('cart')
                <p role="alert" class="text-sm text-danger">{{ $message }}</p>
            @enderror

            @if ($selected->available() > 0)
                <div wire:key="buy-{{ $selected->id }}" class="flex flex-wrap items-center gap-3">
                    <x-ui.quantity-stepper :value="$quantity" :max="min($selected->available(), config('shop.max_line_quantity'))" wire:model="quantity" />
                    <div class="hidden flex-1 md:block">
                        <x-ui.button class="w-full" wire:click="addToCart({{ $selected->id }})" loading="addToCart">Add to cart</x-ui.button>
                    </div>
                </div>
            @endif

            {{-- Stays within thumb reach on phones. --}}
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface p-3 md:hidden">
                <x-ui.button class="w-full" wire:click="addToCart({{ $selected->id }})" loading="addToCart" :disabled="$selected->available() === 0">
                    {{ $selected->available() === 0 ? 'Out of stock' : 'Add to cart' }}
                </x-ui.button>
            </div>

            @if ($product->description)
                <div class="whitespace-pre-line text-ink-soft">{{ $product->description }}</div>
            @endif
        </div>
    </div>
</div>
