@props(['items']) {{-- label => url; the last item is the current page --}}
<nav aria-label="Breadcrumb" {{ $attributes->class('text-sm text-ink-soft') }}>
    <ol class="flex flex-wrap items-center gap-x-2">
        @foreach ($items as $label => $url)
            <li class="flex items-center gap-2">
                @if ($loop->last)
                    <span aria-current="page" class="text-ink">{{ $label }}</span>
                @else
                    <a href="{{ $url }}" wire:navigate class="py-1 hover:underline">{{ $label }}</a>
                    <span aria-hidden="true">/</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
