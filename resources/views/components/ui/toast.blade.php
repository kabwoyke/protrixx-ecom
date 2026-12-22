{{-- Listens for: $this->dispatch('toast', message: 'Added to cart') --}}
<div
    x-data="{ message: '', timer: null }"
    x-on:toast.window="message = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => message = '', 4000)"
    role="status"
    aria-live="polite"
    class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex justify-center px-4"
>
    <p x-show="message" x-text="message" x-transition x-cloak class="rounded-control bg-ink px-4 py-3 text-sm text-surface shadow-lg"></p>
</div>
