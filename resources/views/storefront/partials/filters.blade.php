{{-- Rendered in the sidebar and in the phone drawer, so ids take a prefix. --}}
<div class="space-y-4">
    <label class="flex min-h-11 items-center gap-3 text-sm font-medium">
        <input type="checkbox" wire:model.live="inStock" class="size-5 accent-brand">
        In stock only
    </label>
    <x-ui.input id="{{ $prefix }}-min" name="minPrice" label="Minimum price (KES)" inputmode="decimal" wire:model.live.debounce.400ms="minPrice" />
    <x-ui.input id="{{ $prefix }}-max" name="maxPrice" label="Maximum price (KES)" inputmode="decimal" wire:model.live.debounce.400ms="maxPrice" />
    <x-ui.button variant="secondary" class="w-full" wire:click="clearFilters" loading="clearFilters">Clear filters</x-ui.button>
</div>
