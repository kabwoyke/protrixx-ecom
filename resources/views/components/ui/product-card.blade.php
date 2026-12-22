@props(['name', 'href', 'price', 'compareAt' => null, 'image' => null, 'soldOut' => false])
<article {{ $attributes->class('group relative') }}>
    <div class="relative aspect-4/5 overflow-hidden rounded-card bg-muted">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $name }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center text-sm text-ink-soft" aria-hidden="true">No photo</div>
        @endif
        @if ($soldOut)
            <x-ui.badge class="absolute top-2 left-2 bg-surface!">Sold out</x-ui.badge>
        @endif
    </div>
    <h3 class="mt-3 text-sm font-medium">
        {{-- The stretched link makes the whole card clickable with a single tab stop. --}}
        <a href="{{ $href }}" wire:navigate class="after:absolute after:inset-0">{{ $name }}</a>
    </h3>
    <x-ui.price :amount="$price" :compare-at="$compareAt" class="mt-1 text-sm" />
</article>
