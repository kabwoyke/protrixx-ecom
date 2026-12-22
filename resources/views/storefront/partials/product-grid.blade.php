<div class="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
    @foreach ($products as $product)
        @php($photo = $product->getFirstMedia('images'))
        <x-ui.product-card
            wire:key="product-{{ $product->id }}"
            :name="$product->name"
            :href="route('product', $product)"
            :price="$product->lowestPrice()"
            :from="$product->hasPriceRange()"
            :sold-out="$product->isSoldOut()"
            :image="$photo?->getUrl('card')"
            :srcset="$photo?->getSrcset('card')"
        />
    @endforeach
</div>
