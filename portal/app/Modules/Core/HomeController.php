<?php

namespace App\Modules\Core;

use App\Modules\Categories\Category;
use App\Modules\Listings\Listing;
use App\Modules\Locations\Location;
use Illuminate\Contracts\View\View;

final class HomeController
{
    public function __invoke(): View
    {
        return view('market.home', [
            'categories' => Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'listings' => Listing::publicCatalog()->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get(),
        ]);
    }
}
