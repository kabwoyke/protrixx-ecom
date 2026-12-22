@props(['steps', 'current' => 0]) {{-- steps: list of labels; current: index of the latest reached step --}}
<ol {{ $attributes->class('space-y-4') }}>
    @foreach ($steps as $step)
        <li class="flex items-center gap-3" @if ($loop->index === $current) aria-current="step" @endif>
            <span @class([
                'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                'bg-brand text-brand-contrast' => $loop->index <= $current,
                'bg-muted text-ink-soft' => $loop->index > $current,
            ]) aria-hidden="true">{{ $loop->index < $current ? '✓' : $loop->iteration }}</span>
            <span @class(['font-semibold' => $loop->index === $current, 'text-ink-soft' => $loop->index > $current])>
                {{ $step }}
                @if ($loop->index < $current) <span class="sr-only">(done)</span> @endif
            </span>
        </li>
    @endforeach
</ol>
