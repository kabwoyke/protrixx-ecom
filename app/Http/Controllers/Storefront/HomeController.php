<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('storefront.home', [
            'categories' => Category::query()->whereNull('parent_id')->where('is_active', true)->with('media')->orderBy('name')->get(),
            'featured' => Product::query()->published()->forCards()->where('is_featured', true)->latest()->latest('id')->limit(8)->get(),
            'newest' => Product::query()->published()->forCards()->latest()->latest('id')->limit(8)->get(),
        ]);
    }
}
