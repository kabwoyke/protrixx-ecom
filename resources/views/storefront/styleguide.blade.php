@php
    use App\Support\Money;
@endphp
<x-layouts.storefront title="Styleguide">
    <div class="space-y-12">
        <x-ui.breadcrumbs :items="['Home' => route('home'), 'Styleguide' => null]" />

        <section class="flex flex-wrap items-center gap-3">
            <x-ui.button x-data x-on:click="$dispatch('toast', { message: 'Added to cart' })">Primary</x-ui.button>
            <x-ui.button variant="secondary" x-data x-on:click="$dispatch('open-dialog', 'demo-modal')">Open modal</x-ui.button>
            <x-ui.button variant="ghost" x-data x-on:click="$dispatch('open-dialog', 'demo-drawer')">Open drawer</x-ui.button>
            <x-ui.button disabled>Disabled</x-ui.button>
        </section>

        <section class="flex flex-wrap gap-2">
            @foreach (['neutral', 'brand', 'accent', 'success', 'warning', 'danger'] as $tone)
                <x-ui.badge :tone="$tone">{{ ucfirst($tone) }}</x-ui.badge>
            @endforeach
        </section>

        <section class="grid max-w-xl gap-4 sm:grid-cols-2">
            <x-ui.input name="phone" label="M-Pesa phone number" type="tel" inputmode="tel" hint="For example 0712 345 678" />
            <x-ui.select name="zone" label="Delivery zone" placeholder="Choose a zone" :options="['cbd' => 'Nairobi CBD', 'west' => 'Westlands']" />
            <x-ui.quantity-stepper :max="5" />
        </section>

        <section class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            <x-ui.product-card name="Canvas tote bag" :href="route('home')" :price="Money::shillings(1250)" :compare-at="Money::shillings(1600)" />
            <x-ui.product-card name="A product with a much longer name that has to wrap" :href="route('home')" :price="Money::shillings(125000)" sold-out />
            <div class="space-y-3">
                <x-ui.skeleton class="aspect-4/5 rounded-card" />
                <x-ui.skeleton class="h-4 w-3/4" />
                <x-ui.skeleton class="h-4 w-1/3" />
            </div>
        </section>

        <x-ui.order-timeline :steps="['Paid', 'Processing', 'Shipped', 'Delivered']" :current="1" />

        <x-ui.empty-state title="Your cart is empty" message="Items you add will show up here.">
            <x-ui.button :href="route('home')">Start shopping</x-ui.button>
        </x-ui.empty-state>
    </div>

    <x-ui.modal name="demo-modal" title="Modal">A short confirmation goes here.</x-ui.modal>
    <x-ui.drawer name="demo-drawer" title="Your cart">Cart lines go here.</x-ui.drawer>
</x-layouts.storefront>
