<?php

namespace App\Modules\Companies;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Search\SearchText;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use stdClass;

final class CompanyCatalog
{
    public const SORTS = ['relevance' => 'Trafność', 'rating' => 'Najlepiej oceniane', 'reviews' => 'Najwięcej opinii', 'newest' => 'Najnowsze',
        'nearest' => 'Najbliższe', 'popular' => 'Popularność'];

    public function __construct(private CatalogTree $tree, private SearchText $search) {}

    /** @return array{filters:array<string,mixed>,category:?stdClass,location:?stdClass,area:?stdClass} */
    public function criteria(Request $request, ?string $categorySlug = null, ?string $locationSlug = null): array
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'min:2', 'max:90'], 'kategoria' => ['nullable', 'string', 'max:120'],
            'lokalizacja' => ['nullable', 'string', 'max:120'], 'obszar' => ['nullable', 'string', 'max:120'],
            'promien' => ['nullable', 'integer', 'min:2', 'max:100'], 'ocena' => ['nullable', 'integer', 'between:1,5'],
            'opinie' => ['nullable', 'integer', 'min:1', 'max:1000'], 'zweryfikowane' => ['nullable', 'boolean'], 'telefon' => ['nullable', 'boolean'],
            'www' => ['nullable', 'boolean'], 'portfolio' => ['nullable', 'boolean'], 'oferty' => ['nullable', 'boolean'], 'otwarte' => ['nullable', 'boolean'],
            'sortuj' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))], 'widok' => ['nullable', 'in:grid,list,map'],
            'page' => ['nullable', 'integer', 'between:1,500']]);
        $categoryKey = $categorySlug ?? ($filters['kategoria'] ?? null);
        $locationKey = $locationSlug ?? ($filters['lokalizacja'] ?? null);
        $category = $categoryKey === null ? null : $this->tree->find('category', $categoryKey);
        $location = $locationKey === null ? null : $this->tree->find('location', $locationKey);
        $area = isset($filters['obszar']) ? $this->tree->find('location', $filters['obszar']) : null;
        abort_if(($categoryKey !== null && $category === null) || ($locationKey !== null && $location === null) || (isset($filters['obszar']) && $area === null), 404);
        if ($category !== null) {
            $filters['kategoria'] = $category->slug;
        }
        if ($location !== null) {
            $filters['lokalizacja'] = $location->slug;
        }

        return compact('filters', 'category', 'location', 'area');
    }

    /** @param array{filters:array<string,mixed>,category:?stdClass,location:?stdClass,area:?stdClass} $criteria */
    public function matching(array $criteria, bool $sorted = true): Builder
    {
        ['filters' => $filters, 'category' => $category, 'location' => $location, 'area' => $area] = $criteria;
        $query = CompanyData::publicQuery();
        $tokens = isset($filters['q']) ? $this->search->booleanQuery($this->search->groups($filters['q'])) : '';
        if ($tokens !== '') {
            $query->whereRaw('MATCH(c.name,c.search_text) AGAINST (? IN BOOLEAN MODE)', [$tokens]);
        }
        if ($category) {
            $nodes = $this->tree->descendants('category', $category->id);
            $query->whereExists(static fn ($row) => $row->from('company_topics as ct')->selectRaw('1')->whereColumn('ct.company_id', 'c.id')->whereIn('ct.category_id', $nodes));
        }
        $coords = $location && $location->reference_latitude !== null;
        $distance = 'ST_Distance_Sphere(POINT(c.lng,c.lat),POINT(?,?))';
        $point = $coords ? [(float) $location->reference_longitude, (float) $location->reference_latitude] : [];
        if ($coords && isset($filters['promien'])) {
            $km = (int) $filters['promien'];
            [$lon, $lat] = $point;
            $query->whereBetween('c.lat', [$lat - $km / 105, $lat + $km / 105])->whereBetween('c.lng', [$lon - $km / 57, $lon + $km / 57])
                ->whereRaw($distance.' <= ?', [...$point, $km * 1000]);
        } elseif ($location) {
            $query->whereIn('c.location_id', $this->tree->descendants('location', $location->id));
        }
        if ($area) {
            $places = $this->tree->descendants('location', $area->id);
            $query->where(static function ($served) use ($area, $places, $distance): void {
                $served->whereIn('c.location_id', $places)->orWhereExists(static fn ($row) => $row->from('company_areas as ca')->selectRaw('1')
                    ->whereColumn('ca.company_id', 'c.id')->whereIn('ca.location_id', $places));
                if ($area->reference_latitude !== null) {
                    $served->orWhere(static fn ($radius) => $radius->whereNotNull('c.radius_km')
                        ->whereBetween('c.lat', [(float) $area->reference_latitude - 1, (float) $area->reference_latitude + 1])
                        ->whereBetween('c.lng', [(float) $area->reference_longitude - 2, (float) $area->reference_longitude + 2])
                        ->whereRaw($distance.' <= c.radius_km * 1000', [$area->reference_longitude, $area->reference_latitude]));
                }
            });
        }
        foreach (['telefon' => 'has_phone', 'www' => 'has_website', 'portfolio' => 'has_portfolio'] as $name => $column) {
            if (! empty($filters[$name])) {
                $query->where('c.'.$column, true);
            }
        }
        if (! empty($filters['zweryfikowane'])) {
            $query->where('c.verified_until', '>', now());
        }
        if (isset($filters['ocena'])) {
            $query->where('c.rating_count', '>', 0)->whereRaw('c.rating_total >= c.rating_count * ?', [(int) $filters['ocena']]);
        }
        if (isset($filters['opinie'])) {
            $query->where('c.rating_count', '>=', $filters['opinie']);
        }
        if (! empty($filters['otwarte'])) {
            CompanyHours::openFilter($query);
        }
        if (! empty($filters['oferty'])) {
            $query->whereExists(static fn ($offers) => self::scopeOffers($offers->from('listings')->selectRaw('1'))
                ->where('listings.catalog_active', 1)->where('listings.visibility', 'public')->where('listings.published_at', '<=', now())
                ->where(static fn ($expire) => $expire->whereNull('listings.expires_at')->orWhere('listings.expires_at', '>', now())));
        }
        if (! $sorted) {
            return $query;
        }
        $sort = $filters['sortuj'] ?? 'relevance';
        match ($sort) {
            'rating' => $query->orderByDesc('c.rating_rank')->orderByDesc('c.rating_count'),
            'reviews' => $query->orderByDesc('c.rating_count')->orderByDesc('c.rating_rank'),
            'popular' => $query->orderByDesc('c.views_count'),
            'nearest' => $coords ? $query->whereNotNull('c.lat')->orderByRaw($distance.' ASC', $point) : $query->orderByDesc('c.published_at'),
            'relevance' => $tokens !== '' ? $query->orderByRaw('MATCH(c.name,c.search_text) AGAINST (? IN BOOLEAN MODE) DESC', [$tokens]) : $query->orderByDesc('c.published_at'),
            default => $query->orderByDesc('c.published_at'),
        };

        return $query->orderByDesc('c.id');
    }

    private static function scopeOffers(Builder $query): Builder
    {
        return $query->whereColumn('listings.owner_id', 'c.owner_id')->where(static fn ($links) => $links->whereColumn('listings.company_site_id', 'c.id')->orWhere(static fn ($legacy) => $legacy
            ->whereNull('listings.company_site_id')->whereColumn('listings.company_id', 'c.profile_user_id')->whereColumn('c.owner_id', 'c.profile_user_id')));
    }

    public function landing(?stdClass $category, ?stdClass $location): string
    {
        return match (true) {
            $category && $location => route('companies.category', [$category->slug, $location->slug]),
            $category !== null => route('companies.category', $category->slug),
            $location !== null => route('companies.location', $location->slug),
            default => route('companies.index'),
        };
    }
}
