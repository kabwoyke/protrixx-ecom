@props([
    'amount', // App\Support\Money
    'compareAt' => null,
])
<span {{ $attributes->class('inline-flex flex-wrap items-baseline gap-x-2') }}>
    <span class="font-semibold">{{ $amount->format() }}</span>
    @if ($compareAt && $compareAt->cents > $amount->cents)
        <s class="text-sm text-ink-soft"><span class="sr-only">Was </span>{{ $compareAt->format() }}</s>
    @endif
</span>
