<div class="space-y-6">
    <x-ui.breadcrumbs :items="$category
        ? ['Home' => route('home'), 'Shop' => route('shop'), $category->name => null]
        : ['Home' => route('home'), 'Shop' => null]" />

    <h1 class="text-2xl font-semibold">{{ $title }}</h1>

    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-0 flex-1 basis-56">
            <x-ui.input name="search" label="Search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" />
        </div>
        <div class="flex-1 basis-40 sm:max-w-56">
            <x-ui.select name="sort" label="Sort by" :options="\App\Livewire\ProductListing::SORTS" :selected="$sort" wire:model.live="sort" />
        </div>
        <x-ui.button variant="secondary" class="lg:hidden" x-data x-on:click="$dispatch('open-dialog', 'filters')">Filters</x-ui.button>
    </div>

    <div class="lg:flex lg:gap-8">
        <aside class="hidden w-60 shrink-0 lg:block" aria-label="Filters">
            @include('storefront.partials.filters', ['prefix' => 'side'])
        </aside>

        <div class="min-w-0 flex-1">
            <p class="mb-4 text-sm text-ink-soft" role="status">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>

            <div wire:loading.delay.grid wire:target="search, sort, inStock, minPrice, maxPrice, clearFilters, gotoPage, nextPage, previousPage" class="hidden grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach (range(1, 4) as $i)
                    <x-ui.skeleton class="aspect-4/5 rounded-card" />
                @endforeach
            </div>

            <div wire:loading.delay.remove wire:target="search, sort, inStock, minPrice, maxPrice, clearFilters, gotoPage, nextPage, previousPage">
                @if ($products->isEmpty())
                    <x-ui.empty-state title="Nothing matches" message="Try another word or remove some filters.">
                        <x-ui.button wire:click="clearFilters" loading="clearFilters">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    @include('storefront.partials.product-grid', ['products' => $products])
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <x-ui.drawer name="filters" title="Filters">
        @include('storefront.partials.filters', ['prefix' => 'drawer'])
    </x-ui.drawer>
</div>
