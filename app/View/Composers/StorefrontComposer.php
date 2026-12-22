<?php

namespace App\View\Composers;

use App\Domain\Catalog\Category;
use Illuminate\View\View;

class StorefrontComposer
{
    public function compose(View $view): void
    {
        $view->with('navCategories', Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']));
    }
}
