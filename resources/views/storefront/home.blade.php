<x-layouts.storefront>
    <div class="space-y-12">
        <section class="rounded-card bg-brand px-6 py-12 text-brand-contrast sm:px-12 sm:py-20">
            <h1 class="max-w-xl text-3xl font-semibold sm:text-5xl">{{ config('app.name') }}</h1>
            <p class="mt-3 max-w-md">Order online and pay with M-Pesa.</p>
            <x-ui.button variant="secondary" :href="route('shop')" wire:navigate class="mt-6">Shop now</x-ui.button>
        </section>

        @if ($categories->isNotEmpty())
            <section aria-labelledby="categories-heading">
                <h2 id="categories-heading" class="mb-4 text-xl font-semibold">Shop by category</h2>
                <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ route('category', $category) }}" wire:navigate class="group block overflow-hidden rounded-card border border-line">
                                @if ($image = $category->getFirstMediaUrl('image', 'tile'))
                                    <img src="{{ $image }}" alt="" loading="lazy" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="aspect-square bg-muted"></div>
                                @endif
                                <span class="block px-3 py-3 text-sm font-medium">{{ $category->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($featured->isNotEmpty())
            <section aria-labelledby="featured-heading">
                <h2 id="featured-heading" class="mb-4 text-xl font-semibold">Featured</h2>
                @include('storefront.partials.product-grid', ['products' => $featured])
            </section>
        @endif

        @if ($newest->isNotEmpty())
            <section aria-labelledby="new-heading">
                <h2 id="new-heading" class="mb-4 text-xl font-semibold">New in</h2>
                @include('storefront.partials.product-grid', ['products' => $newest])
            </section>
        @else
            <x-ui.empty-state title="The shop is being set up" message="Products will appear here soon." />
        @endif

        <section aria-label="Why shop with us" class="grid gap-4 rounded-card bg-muted p-6 text-sm sm:grid-cols-3">
            <p><strong class="block">Pay with M-Pesa</strong>No card needed.</p>
            <p><strong class="block">Delivery</strong>To your area, with the fee shown before you pay.</p>
            <p><strong class="block">Real stock</strong>What you see is what we have.</p>
        </section>
    </div>
</x-layouts.storefront>
