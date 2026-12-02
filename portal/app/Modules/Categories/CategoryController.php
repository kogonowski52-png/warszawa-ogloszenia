<?php

namespace App\Modules\Categories;

use Illuminate\Contracts\View\View;

final class CategoryController
{
    public function __invoke(): View
    {
        return view('market.categories', [
            'categories' => Category::query()->where('is_active', true)->whereNull('parent_id')->with('children')->orderBy('name')->simplePaginate(24),
        ]);
    }
}
