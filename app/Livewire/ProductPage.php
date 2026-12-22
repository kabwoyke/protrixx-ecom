<?php

namespace App\Livewire;

use App\Domain\Cart\CartException;
use App\Domain\Cart\CurrentCart;
use App\Domain\Cart\SetCartQuantity;
use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class ProductPage extends Component
{
    #[Locked]
    public int $productId;

    #[Url(as: 'variant')]
    public ?int $variantId = null;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
    }

    public int $quantity = 1;

    public function addToCart(int $variantId, CurrentCart $currentCart, SetCartQuantity $cartQuantity): void
    {
        $this->resetErrorBag('cart');
        $product = Product::query()->published()->findOrFail($this->productId);

        try {
            if (! $product->variants()->whereKey($variantId)->exists()) {
                throw new CartException('That option is no longer available.');
            }

            $cartQuantity->add($currentCart->findOrCreate(), $variantId, $this->quantity);
        } catch (CartException $e) {
            $this->addError('cart', $e->getMessage());

            return;
        }

        $this->quantity = 1;
        $this->dispatch('cart-updated');
        $this->js("window.dispatchEvent(new CustomEvent('open-dialog', { detail: 'cart' }))");
    }

    public function render(): View
    {
        // Re-checked on every request, so hiding a product takes effect on open pages too.
        $product = Product::query()->published()->with(['variants', 'media', 'categories'])->findOrFail($this->productId);

        $selected = $product->variants->firstWhere('id', $this->variantId)
            ?? $product->variants->first(fn ($variant) => $variant->available() > 0)
            ?? $product->variants->first();

        $tree = new CategoryTree;

        return view('livewire.product-page', [
            'product' => $product,
            'selected' => $selected,
            'category' => $product->categories->first(fn ($category) => $tree->isVisible($category->id)),
        ])->title($product->name);
    }
}
