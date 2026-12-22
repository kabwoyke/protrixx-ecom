<?php

namespace App\Livewire;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\Product;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.storefront')]
class ProductListing extends Component
{
    use WithPagination;

    public const SORTS = [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name',
    ];

    #[Locked]
    public ?int $categoryId = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    #[Url(as: 'stock', except: false)]
    public bool $inStock = false;

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    public function mount(?Category $category = null): void
    {
        if ($category?->exists) {
            abort_unless((new CategoryTree)->isVisible($category->id), 404);

            $this->categoryId = $category->id;
        }
    }

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'inStock', 'minPrice', 'maxPrice', 'sort');
        $this->resetPage();
    }

    public function render(): View
    {
        $category = $this->categoryId ? Category::query()->findOrFail($this->categoryId) : null;
        $title = $category->name ?? 'Shop';

        return view('livewire.product-listing', [
            'title' => $title,
            'category' => $category,
            'products' => $this->products(),
        ])->title($title);
    }

    /** @return LengthAwarePaginator<int, Product> */
    private function products(): LengthAwarePaginator
    {
        $term = mb_substr(trim($this->search), 0, 100);
        $like = '%'.addcslashes($term, '%_\\').'%';
        $min = $this->price($this->minPrice);
        $max = $this->price($this->maxPrice);

        $query = Product::query()
            ->published()
            ->forCards()
            ->when($this->categoryId, fn (Builder $query, int $id) => $query->whereHas(
                'categories',
                fn (Builder $categories) => $categories->whereKey((new CategoryTree)->branch($id)),
            ))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('name', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('variants', fn (Builder $variants) => $variants->where('sku', 'like', $like))));

        // One constraint, so a single variant has to satisfy price and stock together.
        if ($this->inStock || $min !== null || $max !== null) {
            $query->whereHas('variants', function (Builder $variants) use ($min, $max): void {
                $variants
                    ->when($this->inStock, fn (Builder $q) => $q->whereColumn('stock', '>', 'reserved'))
                    ->when($min !== null, fn (Builder $q) => $q->where('price', '>=', $min))
                    ->when($max !== null, fn (Builder $q) => $q->where('price', '<=', $max));
            });
        }

        match ($this->sort) {
            'price_asc' => $query->withMin('variants', 'price')->orderBy('variants_min_price'),
            'price_desc' => $query->withMin('variants', 'price')->orderByDesc('variants_min_price'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return $query->orderByDesc('id')->paginate(12);
    }

    /** Cents, or null when the box is empty or not an amount. The query string is untrusted. */
    private function price(string $input): ?int
    {
        try {
            return $input === '' ? null : max(0, Money::shillings($input)->cents);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
