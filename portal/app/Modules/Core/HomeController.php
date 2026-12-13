<?php

namespace App\Modules\Core;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\ServiceRequests\RequestCatalog;
use App\Modules\ServiceRequests\RequestData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as Items;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class HomeController
{
    public function __invoke(Request $request, CatalogTree $catalog): View
    {
        $appearance = Appearance::get();
        $categories = $catalog->roots();
        $locations = $catalog->places();
        $base = Listing::publicCatalog()->withoutEagerLoads();
        $limit = (int) $appearance['listing_limit'];
        $sponsored = PromotionInventory::select(Listing::publicCatalog()->where('status', 'published'), 'listings', ['home'])->take($limit);
        $recent = $request->session()->get('listings.recent', []);
        $listings = (clone $base)->forceIndex('listings_catalog_latest')->whereNotIn('id', $sponsored->pluck('item.id'))
            ->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();
        $used = $listings->pluck('id')->all();
        $used = [...$used, ...$sponsored->pluck('item.id')->all()];
        $sections = [];
        if ($recent !== []) {
            $sections['Ostatnio przeglądane'] = (clone $base)->whereIn('id', $recent)->whereNotIn('id', $used)->limit(4)->get()
                ->sortBy(static fn (Listing $item) => array_search($item->id, $recent, true));
            $used = [...$used, ...$sections['Ostatnio przeglądane']->pluck('id')->all()];
        }
        $industry = [];
        foreach (['uslugi', 'nieruchomosci', 'motoryzacja', 'praca'] as $slug) {
            $root = $categories->firstWhere('slug', $slug);
            if ($root) {
                $industry[$root->name] = (clone $base)->forceIndex('listings_catalog_category')
                    ->whereIn('category_id', $catalog->descendants('category', (int) $root->id));
            }
        }
        foreach ($industry + [
            'Popularne ogłoszenia' => (clone $base)->forceIndex('listings_popular')->where('popularity', '>', 0)->orderByDesc('popularity'),
            'Oferty firmowe' => (clone $base)->forceIndex('listings_catalog_company')->where('catalog_company', 1),
            'Oferty z okolic '.InstallationProfile::current()->cityGenitive => (clone $base)->forceIndex('listings_catalog_location')->whereIn('location_id', $locations->whereIn('kind', ['town', 'village'])->pluck('id')),
        ] as $title => $query) {
            $sections[$title] = $query->whereNotIn('id', $used)->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
            $used = [...$used, ...$sections[$title]->pluck('id')->all()];
        }
        $items = $listings->all();
        foreach ($sections as $section) {
            $items = [...$items, ...$section->all()];
        }
        (new Collection($items))->load(['category:id,name,slug', 'location:id,name,slug', 'coverImage']);

        $sponsoredCompanies = PromotionInventory::select(CompanyData::publicQuery(), 'companies', ['company_home']);
        $recentCompanies = CompanyData::publicQuery()->orderByDesc('c.published_at')->orderByDesc('c.id')->limit(4)->get();
        $showcaseCompanies = $sponsoredCompanies->pluck('item')->concat($recentCompanies)->unique('id')->take(4);
        $companyMedia = $this->companyMedia($showcaseCompanies);
        $jobs = RequestCatalog::listing()->addSelect('c.slug as category_slug')->where('j.state', 'active')
            ->orderByDesc('j.published_at')->orderByDesc('j.id')->limit(3)->get();
        $highlighted = PromotionInventory::highlights(array_map(fn (Listing $item): int => $item->id, $items));
        $figures = $this->figures($catalog, $categories, $locations);

        return view('market.home', [
            'appearance' => $appearance, 'categories' => $categories->keyBy('slug'), 'locations' => $locations->keyBy('slug'),
            'listings' => $listings, 'sponsored' => $sponsored, 'highlighted' => $highlighted, 'sections' => $sections,
            'companies' => $showcaseCompanies, 'companyPromos' => $sponsoredCompanies->keyBy('item.id'),
            'companyMedia' => $companyMedia, 'recentCompanies' => $recentCompanies,
            'jobs' => $jobs, 'jobTopics' => RequestCatalog::homeTopics(), 'figures' => $figures,
        ]);
    }

    /**
     * @param  Items<int, \stdClass>  $categories
     * @param  Items<int, \stdClass>  $locations
     * @return array{listings: int, companies: int, jobs: int, categories: array<string, int>, districts: array<string, int>}
     */
    private function figures(CatalogTree $catalog, Items $categories, Items $locations): array
    {
        return Cache::remember('premium.home.figures', 120, static function () use ($catalog, $categories, $locations): array {
            $public = Listing::publicCatalog()->withoutEagerLoads();
            $counts = (clone $public)->groupBy('category_id')->selectRaw('category_id, COUNT(*) AS quantity')->pluck('quantity', 'category_id');
            $byPlace = $public->groupBy('location_id')->selectRaw('location_id, COUNT(*) AS quantity')->pluck('quantity', 'location_id');
            $categoryCounts = [];
            foreach ($categories->whereIn('slug', array_keys(Appearance::CATEGORIES)) as $category) {
                $categoryCounts[$category->slug] = array_sum(array_map(
                    static fn (int $id): int => (int) $counts->get($id),
                    $catalog->descendants('category', (int) $category->id),
                ));
            }
            $districtCounts = [];
            foreach ($locations->whereIn('slug', array_keys(Appearance::localAreas())) as $location) {
                $districtCounts[$location->slug] = array_sum(array_map(
                    static fn (int $id): int => (int) $byPlace->get($id),
                    $catalog->descendants('location', (int) $location->id),
                ));
            }

            return ['listings' => (int) $counts->sum(), 'companies' => CompanyData::publicQuery()->count(),
                'jobs' => RequestData::publicQuery()->where('j.state', 'active')->count(),
                'categories' => $categoryCounts, 'districts' => $districtCounts];
        });
    }

    /**
     * @param  Items<int, \stdClass>  $companies
     * @return Items<int, Items<int, \stdClass>>
     */
    private function companyMedia(Items $companies): Items
    {
        return DB::table('company_assets as media')->whereIn('media.company_id', $companies->pluck('id'))
            ->whereIn('media.kind', ['cover', 'logo', 'entry'])->whereNotNull('media.published_at')->whereNull('media.removed_at')
            ->where(static fn ($query) => $query->whereNull('media.entry_id')
                ->orWhereExists(static fn ($entry) => $entry->from('company_entries')->selectRaw('1')
                    ->whereColumn('id', 'media.entry_id')->whereNotNull('public_data')))
            ->orderBy('media.public_position')->orderBy('media.id')->get(['media.company_id', 'media.kind', 'media.public_id'])->groupBy('company_id');
    }
}
