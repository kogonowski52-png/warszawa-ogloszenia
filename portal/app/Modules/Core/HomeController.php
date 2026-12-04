<?php

namespace App\Modules\Core;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\ServiceRequests\RequestCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class HomeController
{
    public function __invoke(Request $request): View
    {
        $catalog = app(CatalogTree::class);
        $categories = $catalog->roots();
        $locations = $catalog->places();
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
                ->whereIn('location_id', $locations->whereIn('kind', ['city', 'district', 'area'])->pluck('id')),
            'Oferty z okolic Warszawy' => (clone $base)->forceIndex('listings_catalog_location')->whereIn('location_id', $locations->whereIn('kind', ['town', 'village'])->pluck('id')),
        ] as $title => $query) {
            $sections[$title] = $query->whereNotIn('id', $used)->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
            $used = [...$used, ...$sections[$title]->pluck('id')->all()];
        }
        $items = $listings->all();
        foreach ($sections as $section) {
            $items = [...$items, ...$section->all()];
        }
        (new Collection($items))->load(['category:id,name,slug', 'location:id,name,slug', 'coverImage']);

        $jobs = RequestCatalog::listing()->where('j.state', 'active')->orderByDesc('j.published_at')->orderByDesc('j.id')->limit(3)->get();

        $sponsored = PromotionInventory::select(Listing::publicCatalog()->where('status', 'published'), 'listings', ['home']);
        $sponsoredCompanies = PromotionInventory::select(CompanyData::publicQuery(), 'companies', ['company_home']);
        $highlighted = PromotionInventory::highlights(array_map(fn (Listing $item): int => $item->id, $items));

        return view('market.home', [
            'categories' => $categories, 'locations' => $locations,
            'listings' => $listings, 'sponsored' => $sponsored, 'sponsoredCompanies' => $sponsoredCompanies, 'highlighted' => $highlighted, 'sections' => $sections, 'jobs' => $jobs, 'jobTopics' => RequestCatalog::homeTopics(),
        ]);
    }
}
