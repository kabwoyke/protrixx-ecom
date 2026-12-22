<?php

namespace App\Livewire;

use App\Domain\Cart\CartException;
use App\Domain\Cart\CartItem;
use App\Domain\Cart\CurrentCart;
use App\Domain\Cart\SetCartQuantity;
use App\Domain\Shipping\DeliveryZone;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    /** @var array<int, int> variant id => quantity */
    public array $quantities = [];

    public ?string $problem = null;

    public function mount(): void
    {
        $this->sync();
    }

    #[On('cart-updated')]
    public function sync(): void
    {
        $this->quantities = $this->items()->pluck('qty', 'variant_id')->all();
    }

    public function updatedQuantities(mixed $value, string $variantId): void
    {
        $this->change((int) $variantId, (int) $value);
    }

    public function remove(int $variantId): void
    {
        $this->change($variantId, 0);
    }

    public function render(CurrentCart $currentCart): View
    {
        $items = $this->items();
        $fee = DeliveryZone::query()->active()->min('fee');

        return view('livewire.cart-drawer', [
            'items' => $items,
            'count' => $items->sum('qty'),
            'subtotal' => $items->reduce(fn (Money $sum, CartItem $item) => $sum->add($item->variant->price->multiply($item->qty)), Money::zero()),
            'deliveryFrom' => $fee === null ? null : Money::cents((int) $fee),
        ]);
    }

    private function change(int $variantId, int $quantity): void
    {
        $this->problem = null;
        $cart = app(CurrentCart::class)->find();

        // Only lines already in this visitor's cart can be changed from here.
        if ($cart?->items()->where('variant_id', $variantId)->exists()) {
            try {
                app(SetCartQuantity::class)->handle($cart, $variantId, $quantity);
            } catch (CartException $e) {
                $this->problem = $e->getMessage();
            }
        }

        $this->sync();
        $this->dispatch('cart-changed');
    }

    /** @return Collection<int, CartItem> */
    private function items(): Collection
    {
        return app(CurrentCart::class)->find()?->items()->with(['variant.product.media'])->get() ?? new Collection;
    }
}
