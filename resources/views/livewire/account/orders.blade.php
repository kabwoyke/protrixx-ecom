<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Your orders</h1>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary">Sign out</x-ui.button>
        </form>
    </div>

    @if ($orders->isEmpty())
        <x-ui.empty-state title="No orders yet" message="Orders you place while signed in appear here.">
            <x-ui.button :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
        </x-ui.empty-state>
    @else
        <ul class="divide-y divide-line rounded-card border border-line">
            @foreach ($orders as $order)
                <li wire:key="order-{{ $order->id }}">
                    <a href="{{ route('order', $order->access_token) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-muted">
                        <span>
                            <span class="block font-medium">{{ $order->number }}</span>
                            <span class="text-sm text-ink-soft">{{ $order->created_at->timezone('Africa/Nairobi')->format('j M Y') }} &middot; {{ $order->total->format() }}</span>
                        </span>
                        <x-ui.badge>{{ $order->status->label() }}</x-ui.badge>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $orders->links() }}
    @endif
</div>
