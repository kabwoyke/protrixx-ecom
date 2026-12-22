@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'loading' => null, // Livewire action name: shows a spinner and blocks repeat clicks
])
@php
    $classes = [
        'inline-flex min-h-11 items-center justify-center gap-2 rounded-control px-5 py-2.5 text-sm font-semibold transition',
        'disabled:cursor-not-allowed disabled:opacity-50',
        match ($variant) {
            'secondary' => 'border border-line bg-surface text-ink hover:bg-muted',
            'ghost' => 'text-ink hover:bg-muted',
            default => 'bg-brand text-brand-contrast hover:brightness-110',
        },
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button
        type="{{ $type }}"
        @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif
        {{ $attributes->class($classes) }}
    >
        @if ($loading)
            <span wire:loading wire:target="{{ $loading }}" class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
        @endif
        {{ $slot }}
    </button>
@endif
