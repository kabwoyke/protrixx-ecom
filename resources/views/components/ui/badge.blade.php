@props(['tone' => 'neutral'])
<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
    match ($tone) {
        'brand' => 'bg-brand text-brand-contrast',
        'accent' => 'bg-accent text-ink',
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-accent/15 text-warning',
        'danger' => 'bg-danger/10 text-danger',
        default => 'bg-muted text-ink-soft',
    },
]) }}>{{ $slot }}</span>
