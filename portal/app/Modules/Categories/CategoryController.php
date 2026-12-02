<?php

namespace App\Modules\Categories;

use App\Modules\Catalog\CatalogTree;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CategoryController
{
    public function __invoke(CatalogTree $tree): View
    {
        $roots = $tree->roots();
        $groups = DB::table('categories')->whereIn('parent_id', $roots->pluck('id'))->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get(['parent_id', 'name', 'slug'])->groupBy('parent_id');

        return view('market.categories', ['categories' => $roots, 'groups' => $groups]);
    }

    public function menu(Request $request, CatalogTree $tree): View
    {
        $roots = $tree->roots();
        $groups = DB::table('categories')->whereIn('parent_id', $roots->pluck('id'))->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get(['parent_id', 'name', 'slug'])->groupBy('parent_id');
        $popular = Cache::remember('catalog.popular.categories', 120, static fn () => DB::table('listings')
            ->join('categories', 'categories.id', '=', 'listings.category_id')->where('categories.is_active', true)
            ->where('catalog_active', true)->where('visibility', 'public')->where('published_at', '<=', now())
            ->where(static fn ($row) => $row->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereNotNull('categories.parent_id')->groupBy('categories.slug', 'categories.name')
            ->selectRaw('categories.slug,categories.name,COUNT(*) AS quantity')->orderByDesc('quantity')->limit(6)->get());

        return view('search.megamenu', ['roots' => $roots, 'groups' => $groups, 'popular' => $popular, 'recent' => $request->session()->get('catalog.recent', [])]);
    }
}
