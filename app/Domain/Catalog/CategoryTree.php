<?php

namespace App\Domain\Catalog;

use Illuminate\Support\Collection;

/** Answers hierarchy questions from a single query over the categories table. */
class CategoryTree
{
    /** @var Collection<int, Category> */
    private Collection $categories;

    public function __construct()
    {
        $this->categories = Category::query()->get(['id', 'parent_id', 'is_active'])->keyBy('id');
    }

    /** @return list<int> the category and everything below it */
    public function branch(int $id): array
    {
        $ids = [$id];

        for ($i = 0; $i < count($ids); $i++) {
            foreach ($this->categories->where('parent_id', $ids[$i])->keys() as $child) {
                if (! in_array($child, $ids, true)) {
                    $ids[] = $child;
                }
            }
        }

        return $ids;
    }

    /** A category is shown only when it and every ancestor are active. */
    public function isVisible(int $id): bool
    {
        $seen = [];

        while (($category = $this->categories->get($id)) !== null && ! isset($seen[$id])) {
            if (! $category->is_active) {
                return false;
            }

            if ($category->parent_id === null) {
                return true;
            }

            $seen[$id] = true;
            $id = $category->parent_id;
        }

        return false;
    }
}
