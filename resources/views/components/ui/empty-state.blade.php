@props(['title', 'message' => null])
<div {{ $attributes->class('rounded-card border border-dashed border-line px-6 py-12 text-center') }}>
    <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @if ($message)
        <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">{{ $message }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
