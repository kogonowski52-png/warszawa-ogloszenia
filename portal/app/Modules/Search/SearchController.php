<?php

namespace App\Modules\Search;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionInventory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SearchController
{
    public function __construct(private SearchQuery $query, private CatalogTree $tree, private SearchHistory $history, private SearchMetrics $metrics, private SearchText $text) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        try {
            $criteria = SearchCriteria::parse($request->query());
        } catch (ValidationException $error) {
            return to_route('search')->withErrors($error->errors());
        }
        if ((isset($criteria->values['kategoria']) && $request->query('kategoria') !== $criteria->values['kategoria'])
            || (isset($criteria->values['lokalizacja']) && $request->query('lokalizacja') !== $criteria->values['lokalizacja'])) {
            return redirect()->to(route('search', $criteria->values), 301);
        }
        $edit = null;
        if ($request->has('edycja')) {
            $id = $request->query('edycja');
            abort_unless(is_string($id) && preg_match('/\A[A-Z0-9]{26}\z/D', $id) && $request->user(), 404);
            $edit = DB::table('saved_searches')->where(['user_id' => $request->user()->id, 'public_id' => $id])->first();
            abort_unless($edit !== null, 404);
        }
        $start = hrtime(true);
        $matching = $this->query->matching($criteria);
        $results = clone $matching;
        $this->query->sort($results, $criteria);
        $count = $this->query->count($matching);
        $facets = $this->query->facets($matching, $criteria);
        $data = $this->viewData($criteria);
        $data['searchEdit'] = $edit;
        $data['listings'] = $results->simplePaginate(12)->appends($criteria->values);
        $surfaces = match (true) {
            $criteria->category !== null => ['category', 'search', 'bump'],
            $criteria->location !== null => ['location', 'search', 'bump'],
            default => ['search', 'bump'],
        };
        $categoryIds = $criteria->category ? $this->tree->descendants('category', (int) $criteria->category->id) : [];
        $locationIds = $criteria->location && ! isset($criteria->values['promien'])
            ? $this->tree->descendants('location', (int) $criteria->location->id) : [];
        $data['sponsored'] = $count && ! $request->has('page')
            ? PromotionInventory::select((clone $matching)->where('listings.status', 'published'), 'listings', $surfaces, $categoryIds, $locationIds)
            : collect();
        $data['highlighted'] = PromotionInventory::highlights($data['listings']->pluck('id'));
        $data['count'] = $count;
        $data['facets'] = $facets;
        $data['facetApproximate'] = $count > SearchQuery::FACET_LIMIT;
        $data['alternative'] = $count === 0 && isset($criteria->values['q']) ? $this->text->alternative($criteria->values['q']) : null;
        $this->history->search($request, $criteria);
        if ($request->isMethod('GET') && ! $request->has('page')) {
            $this->metrics->record($request, $criteria, $count, (int) round((hrtime(true) - $start) / 1000000));
        }

        return view('market.search', $data);
    }

    /** @return array<string,mixed> */
    public function viewData(SearchCriteria $criteria): array
    {
        $categories = $this->tree->roots();
        if ($criteria->category && ! $categories->contains('id', $criteria->category->id)) {
            $categories = $categories->concat([$criteria->category]);
        }
        if ($criteria->category) {
            $categories = $categories->concat($this->tree->nodes('category')
                ->where('parent_id', $criteria->category->id)->where('is_active', true)->values())->unique('id');
        }

        return ['filter' => $criteria->values, 'criteria' => $criteria, 'categories' => $categories, 'locations' => $this->tree->places(),
            'radii' => $this->tree->radii(), 'mapOptions' => MapSettings::client()];
    }

    public function map(Request $request): JsonResponse
    {
        abort_unless(config('search.maps.enabled'), 404);
        $bounds = $request->validate([
            'south' => ['required', 'numeric', 'between:50,55'], 'north' => ['required', 'numeric', 'between:50,55', 'gt:south'],
            'west' => ['required', 'numeric', 'between:17,25'], 'east' => ['required', 'numeric', 'between:17,25', 'gt:west'],
        ]);
        if ((float) $bounds['north'] - (float) $bounds['south'] > 1.8 || (float) $bounds['east'] - (float) $bounds['west'] > 2.8) {
            throw ValidationException::withMessages(['north' => 'Przybliż mapę do Warszawy i okolic.']);
        }
        $criteria = SearchCriteria::parse($request->query());
        $geo = $this->query->matching($criteria)->withoutEagerLoads()
            ->join('locations as map_location', 'map_location.id', '=', 'listings.location_id')
            ->whereBetween('map_location.reference_latitude', [$bounds['south'], $bounds['north']])
            ->whereBetween('map_location.reference_longitude', [$bounds['west'], $bounds['east']])
            ->select(['listings.id as offer_id', 'map_location.id as location_id', 'map_location.name as label', 'map_location.slug as slug',
                'map_location.reference_latitude as latitude', 'map_location.reference_longitude as longitude']);
        $grouped = DB::query()->fromSub($geo, 'points')
            ->selectRaw('location_id, label, slug, latitude, longitude, COUNT(*) AS quantity, MAX(offer_id) AS offer_id')
            ->groupBy('location_id', 'label', 'slug', 'latitude', 'longitude')->orderByDesc('quantity')->limit(151)->get();
        $singles = Listing::publicCatalog()->withoutEagerLoads()->whereIn('id', $grouped->where('quantity', 1)->pluck('offer_id'))
            ->get(['id', 'public_id', 'slug', 'title', 'price_mode', 'price_grosze', 'price_to_grosze'])->keyBy('id');
        $placeFilters = Arr::except($criteria->values, ['lokalizacja', 'promien', 'lat', 'lon', 'page', 'widok']);
        if (($placeFilters['sortuj'] ?? null) === 'najblizsze') {
            unset($placeFilters['sortuj']);
        }
        $points = $grouped->take(150)->values()->map(static function ($point) use ($singles, $placeFilters): array {
            $listing = $point->quantity === 1 ? $singles->get($point->offer_id) : null;

            return ['lat' => (float) $point->latitude, 'lon' => (float) $point->longitude, 'label' => $point->label,
                'count' => (int) $point->quantity, 'title' => $listing?->title, 'url' => $listing?->url(), 'price' => $listing?->priceLabel(),
                'placeUrl' => route('search', $placeFilters + ['lokalizacja' => $point->slug, 'widok' => 'lista'])];
        });

        return response()->json(['points' => $points, 'count' => $points->sum('count'),
            'limited' => $grouped->count() > 150]);
    }

    public function track(Request $request): Response
    {
        $data = $request->validate(['event' => ['required', 'in:click,suggestion'],
            'key' => ['required', 'in:listing,category,location,dictionary,editorial,recent,query']]);
        $this->metrics->interaction($request, $data['event'], $data['key']);

        return response()->noContent();
    }
}
