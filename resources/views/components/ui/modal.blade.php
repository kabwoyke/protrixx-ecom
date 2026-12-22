@props([
    'name', // open with $dispatch('open-dialog', 'name')
    'title',
    'panel' => 'm-auto w-[min(32rem,calc(100%-2rem))] max-h-[85dvh] rounded-card',
])
{{-- Native <dialog> provides the focus trap, Escape key and inert background. --}}
<dialog
    x-data
    x-on:open-dialog.window="if ($event.detail === @js($name)) $el.showModal()"
    x-on:close-dialog.window="if ($event.detail === @js($name)) $el.close()"
    x-on:click="if ($event.target === $el) $el.close()"
    wire:ignore.self
    aria-labelledby="{{ $name }}-title"
    {{ $attributes->class(['bg-surface p-0 text-ink shadow-xl backdrop:bg-ink/40', $panel]) }}
>
    <div class="flex h-full max-h-[inherit] flex-col">
        <div class="flex items-center justify-between border-b border-line py-2 pr-2 pl-5">
            <h2 id="{{ $name }}-title" class="text-lg font-semibold">{{ $title }}</h2>
            <button type="button" class="size-11 rounded-control text-2xl hover:bg-muted" x-on:click="$el.closest('dialog').close()" aria-label="Close">&times;</button>
        </div>
        <div class="flex-1 overflow-y-auto p-5">{{ $slot }}</div>
    </div>
</dialog>
