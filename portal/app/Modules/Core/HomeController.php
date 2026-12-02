<?php

namespace App\Modules\Core;

use App\Modules\Categories\Category;
use App\Modules\Listings\Listing;
use App\Modules\Locations\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class HomeController
{
    public function __invoke(Request $request): View
    {
        $categories = Cache::remember('home-categories', 300, fn () => Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('name')->get());
        $locations = Cache::remember('home-locations', 300, fn () => Location::query()->where('is_active', true)->orderBy('name')->get());
        $base = Listing::publicCatalog()->withoutEagerLoads();
        $recent = $request->session()->get('listings.recent', []);
        $listings = (clone $base)->forceIndex('listings_catalog_latest')->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
        $used = $listings->pluck('id')->all();
        $sections = [];
        if ($recent !== []) {
            $sections['Ostatnio przeglądane'] = (clone $base)->whereIn('id', $recent)->whereNotIn('id', $used)->limit(4)->get()
                ->sortBy(static fn (Listing $item) => array_search($item->id, $recent, true));
            $used = [...$used, ...$sections['Ostatnio przeglądane']->pluck('id')->all()];
        }
        foreach ([
            'Popularne ogłoszenia' => (clone $base)->forceIndex('listings_popular')->where('popularity', '>', 0)->orderByDesc('popularity'),
            'Oferty firmowe' => (clone $base)->forceIndex('listings_catalog_company')->where('catalog_company', 1),
            'Usługi w Warszawie' => (clone $base)->forceIndex('listings_catalog_category')->where('category_id', $categories->firstWhere('slug', 'uslugi')?->id)
                ->whereIn('location_id', $locations->whereIn('kind', ['city', 'district'])->modelKeys()),
            'Oferty z okolic Warszawy' => (clone $base)->forceIndex('listings_catalog_location')->whereIn('location_id', $locations->where('kind', 'town')->modelKeys()),
        ] as $title => $query) {
            $sections[$title] = $query->whereNotIn('id', $used)->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
            $used = [...$used, ...$sections[$title]->pluck('id')->all()];
        }
        $items = $listings->all();
        foreach ($sections as $section) {
            $items = [...$items, ...$section->all()];
        }
        (new Collection($items))->load(['category:id,name,slug', 'location:id,name,slug', 'coverImage']);

        return view('market.home', [
            'categories' => $categories, 'locations' => $locations,
            'listings' => $listings, 'sections' => $sections,
        ]);
    }
}
