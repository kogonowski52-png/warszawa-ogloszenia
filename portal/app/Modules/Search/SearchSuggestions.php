<?php

namespace App\Modules\Search;

use App\Modules\Listings\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SearchSuggestions
{
    public function __invoke(Request $request, SearchHistory $history): JsonResponse
    {
        $input = $request->validate(['q' => ['required', 'string', 'min:2', 'max:60'],
            'zakres' => ['nullable', 'in:location,category']]);
        $phrase = SearchText::fold($input['q']);
        if (strlen($phrase) < 2) {
            return response()->json(['items' => []]);
        }
        $scope = $input['zakres'] ?? null;
        $shared = Cache::remember('search.suggest:'.($scope ?? 'all').':'.hash('sha256', $phrase), 90,
            fn () => $this->references($phrase, $scope));
        $items = $shared;
        if (! $scope) {
            foreach ($history->searches($request) as $recent) {
                if (isset($recent['q']) && str_starts_with(SearchText::fold($recent['q']), $phrase)) {
                    $items[] = ['group' => 'Ostatnie wyszukiwanie', 'type' => 'recent', 'label' => $recent['q'], 'url' => route('search', $recent), 'value' => $recent['q']];
                    break;
                }
            }
            if (strlen($phrase) >= 3) {
                $listings = Listing::publicCatalog()->withoutEagerLoads()->join('listing_search_documents as doc', 'doc.listing_id', '=', 'listings.id')
                    ->where('doc.headline', 'like', $phrase.'%')->orderBy('doc.headline')->limit(3)->get(['listings.public_id', 'listings.slug', 'listings.title']);
                foreach ($listings as $listing) {
                    $items[] = ['group' => 'Oferty', 'type' => 'listing', 'label' => $listing->title, 'url' => $listing->url(), 'value' => $listing->title];
                }
            }
        }

        return response()->json(['items' => array_slice($items, 0, 14)])->header('Cache-Control', 'private, no-store');
    }

    /** @return list<array<string,string>> */
    private function references(string $prefix, ?string $scope): array
    {
        $items = [];
        foreach ($scope ? [$scope] : ['category', 'location'] as $surface) {
            $table = $surface === 'category' ? 'categories' : 'locations';
            $rows = DB::table('catalog_vocabulary as vocabulary')->join($table.' as target', 'target.id', '=', 'vocabulary.entity_id')
                ->where('surface', $surface)->where('prefix', 'like', $prefix.'%')->where('target.is_active', true)
                ->select('target.name', 'target.slug')->distinct()->orderBy('target.name')->limit(5)->get();
            foreach ($rows as $node) {
                $items[] = ['group' => $surface === 'category' ? 'Kategorie' : 'Lokalizacje', 'type' => $surface,
                    'label' => $node->name, 'url' => route('catalog.'.$surface, $node->slug), 'value' => $node->slug];
            }
        }
        if ($scope === null) {
            $brands = DB::table('catalog_dictionary_entries')->whereIn('dictionary_key', ['car-makes', 'car-models', 'electronics-brands'])
                ->where('search_label', 'like', $prefix.'%')->where('is_active', true)->orderBy('search_label')->limit(3)->pluck('label');
            foreach ($brands as $name) {
                $items[] = ['group' => 'Marki i modele', 'type' => 'dictionary', 'label' => $name, 'url' => route('search', ['q' => $name]), 'value' => $name];
            }
            $editorial = DB::table('catalog_vocabulary')->where('surface', 'editorial')->where('prefix', 'like', $prefix.'%')->limit(2)->pluck('label');
            foreach ($editorial as $label) {
                $items[] = ['group' => 'Propozycje redakcji', 'type' => 'editorial', 'label' => $label, 'url' => route('search', ['q' => $label]), 'value' => $label];
            }
            $popular = DB::table('search_daily_metrics')->where('day', '>=', now()->subDays(14)->toDateString())->where('dimension', 'query')
                ->where('metric_key', 'like', $prefix.'%')->groupBy('metric_key')->havingRaw('SUM(searches) >= 5')
                ->orderByRaw('SUM(searches) DESC')->limit(2)->pluck('metric_key');
            foreach ($popular as $label) {
                $items[] = ['group' => 'Popularne wyszukiwania', 'type' => 'query', 'label' => $label, 'url' => route('search', ['q' => $label]), 'value' => $label];
            }
        }

        return $items;
    }
}
