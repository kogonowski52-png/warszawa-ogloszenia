<?php

namespace App\Modules\Search;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Listings\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as SqlBuilder;
use Illuminate\Support\Facades\DB;

final class SearchQuery
{
    public const COUNT_LIMIT = 5000;

    public const FACET_LIMIT = 2500;

    public function __construct(private CatalogTree $tree, private SearchText $text) {}

    /** @return Builder<Listing> */
    public function matching(SearchCriteria $criteria): Builder
    {
        $options = $criteria->values;
        $query = Listing::publicCatalog()->select('listings.*');
        $legacy = (isset($options['q']) || $criteria->attributes !== [])
            && DB::table('listings')->where('catalog_index_revision', 0)->where('catalog_active', true)->where('visibility', 'public')->exists();
        if (isset($options['q'])) {
            $this->phrase($query, $options['q'], $legacy);
        }
        if ($criteria->category) {
            $query->whereIn('listings.category_id', $this->tree->descendants('category', (int) $criteria->category->id));
        }
        if ($criteria->location && ! isset($options['promien'])) {
            $query->whereIn('listings.location_id', $this->tree->descendants('location', (int) $criteria->location->id));
        }
        foreach (['rodzaj' => 'kind', 'stan' => 'product_condition', 'rodzaj_ceny' => 'price_mode'] as $key => $column) {
            if (isset($options[$key])) {
                $query->where('listings.'.$column, $options[$key]);
            }
        }
        if (isset($options['od_dni'])) {
            $query->where('listings.published_at', '>=', now()->subDays((int) $options['od_dni']));
        }
        if (isset($options['zdjecia'])) {
            $query->where(static fn ($row) => $row->whereNotNull('listings.cover_image_id')->orWhereNotNull('listings.cover_filename'));
        }
        if (isset($options['zweryfikowane'])) {
            $query->whereHas('company', static fn ($row) => $row->where('verification_status', 'verified'));
        }
        if (isset($options['konto'])) {
            $query->whereHas('owner', static fn ($row) => $row->where('account_type', $options['konto']));
        }
        if (($options['kontakt'] ?? null) === 'telefon') {
            $query->whereNotNull('listings.phone_cipher');
        } elseif (($options['kontakt'] ?? null) === 'profil') {
            $query->whereHas('owner.profile', static fn ($row) => $row->where('is_public', true));
        }
        if (isset($options['aktywnosc'])) {
            $query->where('listings.status', $options['aktywnosc'] === 'zarezerwowane' ? 'reserved' : 'published');
        }
        if ($criteria->minPrice !== null) {
            $query->where('listings.price_grosze', '>=', $criteria->minPrice);
        }
        if ($criteria->maxPrice !== null) {
            $query->where('listings.price_grosze', '<=', $criteria->maxPrice);
        }
        if (isset($options['cena_m2_od']) || isset($options['cena_m2_do'])) {
            $query->whereRaw("listings.price_grosze / NULLIF(CAST(JSON_UNQUOTE(JSON_EXTRACT(listings.parameters, '$.area')) AS DECIMAL(16,4)),0) BETWEEN ? AND ?",
                [(int) ($options['cena_m2_od'] ?? 0) * 100, (int) ($options['cena_m2_do'] ?? 10000000) * 100]);
        }
        foreach ($criteria->attributes as $key => $values) {
            $this->filterAttribute($query, $key, $criteria->definitions[$key], $values, $legacy);
        }
        if ($criteria->origin && (isset($options['promien']) || ($options['sortuj'] ?? null) === 'najblizsze')) {
            $this->geo($query, $criteria->origin, isset($options['promien']) ? (int) $options['promien'] : null);
        }

        return $query;
    }

    /** @param Builder<Listing> $query */
    public function sort(Builder $query, SearchCriteria $criteria): void
    {
        $sort = $criteria->values['sortuj'] ?? (isset($criteria->values['q']) ? 'trafnosc' : 'najnowsze');
        match ($sort) {
            'trafnosc' => isset($criteria->values['q']) ? $query->orderByDesc('search_score') : $query,
            'najstarsze' => $query->orderBy('listings.published_at')->orderBy('listings.id'),
            'cena' => $query->orderByRaw('listings.price_grosze IS NULL')->orderBy('listings.price_grosze'),
            'najdrozsze' => $query->orderByRaw('listings.price_grosze IS NULL')->orderByDesc('listings.price_grosze'),
            'popularne' => $query->orderByDesc('listings.popularity'),
            'najblizsze' => $query->orderByRaw('catalog_distance IS NULL')->orderBy('catalog_distance'),
            default => $query,
        };
        if ($sort !== 'najstarsze') {
            $query->orderByDesc('listings.published_at')->orderByDesc('listings.id');
        }
    }

    /** @param Builder<Listing> $query */
    public function count(Builder $query): int
    {
        return DB::query()->fromSub((clone $query)->select('listings.id')->withoutEagerLoads()->limit(self::COUNT_LIMIT + 1), 'matches')->count();
    }

    /** @param Builder<Listing> $query
     * @return array<string,array<string,int>>
     */
    public function facets(Builder $query, SearchCriteria $criteria): array
    {
        $fields = array_slice(array_keys(array_filter($criteria->definitions, static fn ($item) => in_array($item['type'], ['select', 'multiple', 'boolean'], true))), 0, 8);
        if ($fields === []) {
            return [];
        }
        $candidates = (clone $query)->select('listings.id')->withoutEagerLoads()->limit(self::FACET_LIMIT);
        $rows = DB::query()->fromSub($candidates, 'matches')->join('listing_search_values as value', 'value.listing_id', '=', 'matches.id')
            ->whereIn('attribute_key', $fields)->whereNotNull('exact_value')
            ->selectRaw('STRAIGHT_JOIN attribute_key, exact_value, COUNT(DISTINCT listing_id) AS quantity')
            ->groupBy('attribute_key', 'exact_value')->orderByDesc('quantity')->limit(100)->get();
        $facets = [];
        foreach ($rows as $item) {
            $facets[$item->attribute_key][$item->exact_value] = (int) $item->quantity;
        }

        return $facets;
    }

    /** @param Builder<Listing> $query */
    private function phrase(Builder $query, string $term, bool $includeLegacy): void
    {
        $groups = $this->text->groups($term);
        $boolean = $this->text->booleanQuery($groups);
        if ($boolean === '') {
            $query->whereRaw('1=0')->selectRaw('0 AS search_score');

            return;
        }
        $score = 'MATCH(doc.headline,doc.searchable) AGAINST (? IN BOOLEAN MODE) + IF(doc.headline = ?,12,IF(doc.headline LIKE ?,5,0))';
        $folded = SearchText::fold($term);
        $bindings = [$boolean, $folded, $folded.'%'];
        if (! $includeLegacy) {
            $query->join('listing_search_documents as doc', 'doc.listing_id', '=', 'listings.id')
                ->whereRaw('MATCH(doc.headline,doc.searchable) AGAINST (? IN BOOLEAN MODE)', [$boolean])
                ->selectRaw($score.' AS search_score', $bindings);

            return;
        }
        $weighted = DB::table('listing_search_documents as doc')->select('doc.listing_id')
            ->selectRaw($score.' AS score', $bindings)
            ->whereRaw('MATCH(doc.headline,doc.searchable) AGAINST (? IN BOOLEAN MODE)', [$boolean]);
        $older = DB::table('listings as legacy')->where('legacy.catalog_index_revision', 0)
            ->where('legacy.catalog_active', true)->where('legacy.visibility', 'public')->selectRaw('legacy.id AS listing_id')
            ->selectRaw('MATCH(legacy.title,legacy.description) AGAINST (? IN BOOLEAN MODE) + IF(legacy.title = ?,12,IF(legacy.title LIKE ?,5,0)) AS score',
                [$boolean, $term, addcslashes($term, '\\%_').'%'])
            ->whereRaw('MATCH(legacy.title,legacy.description) AGAINST (? IN BOOLEAN MODE)', [$boolean]);
        $query->joinSub($weighted->unionAll($older), 'matching_terms', 'matching_terms.listing_id', '=', 'listings.id')
            ->addSelect('matching_terms.score as search_score');
    }

    /** @param Builder<Listing> $query
     * @param  array<string,mixed>  $field
     * @param  array<string,mixed>  $values
     */
    private function filterAttribute(Builder $query, string $key, array $field, array $values, bool $includeLegacy): void
    {
        $list = isset($values['exact']);
        $indexed = static function (SqlBuilder $value) use ($key, $values, $list): void {
            $value->selectRaw('1')->from('listing_search_values')->whereColumn('listing_id', 'listings.id')->where('attribute_key', $key);
            if ($list) {
                $value->whereIn('exact_value', $values['exact']);

                return;
            }
            $value->whereNotNull('value_min');
            foreach (['min' => ['value_max', '>='], 'max' => ['value_min', '<='], 'unit' => ['unit_key', '=']] as $type => [$column,$op]) {
                if (isset($values[$type])) {
                    $value->where($column, $op, $values[$type]);
                }
            }
        };
        if (! $includeLegacy) {
            $query->whereExists($indexed);

            return;
        }
        $query->where(static function ($matches) use ($indexed, $key, $field, $values, $list): void {
            $matches->whereExists($indexed)->orWhere(static function ($legacy) use ($key, $field, $values, $list): void {
                $legacy->where('catalog_index_revision', 0);
                $path = '$."'.$key.'"';
                if ($list) {
                    $legacyFilter = [];
                    foreach ($values['exact'] as $item) {
                        if ($field['type'] === 'boolean') {
                            $item = $item === '1' ? true : false;
                        }
                        // A JSON scalar and an array containing it both satisfy JSON_CONTAINS.
                        $legacyFilter[] = [json_encode($item, JSON_THROW_ON_ERROR), $path];
                    }
                    $legacy->where(static function ($any) use ($legacyFilter): void {
                        foreach ($legacyFilter as $bindings) {
                            $any->orWhereRaw('JSON_CONTAINS(listings.parameters, ?, ?)', $bindings);
                        }
                    });

                    return;
                }
                foreach (['min' => ['to', '>='], 'max' => ['from', '<=']] as $type => [$side,$operator]) {
                    if (isset($values[$type])) {
                        $target = match ($field['type']) {
                            'range' => $path.'.'.$side, 'unit' => $path.'.value', default => $path,
                        };
                        $expression = $field['type'] === 'date' ? "REPLACE(JSON_UNQUOTE(JSON_EXTRACT(listings.parameters, ?)), '-', '')" : 'JSON_UNQUOTE(JSON_EXTRACT(listings.parameters, ?))';
                        $legacy->whereRaw("CAST(NULLIF($expression,'null') AS DECIMAL(16,4)) $operator ?", [$target, $values[$type]]);
                    }
                }
                if (isset($values['unit'])) {
                    $legacy->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(listings.parameters, ?)) = ?', [$path.'.unit', $values['unit']]);
                }
            });
        });
    }

    /** @param Builder<Listing> $query
     * @param  array{float,float}  $origin
     */
    private function geo(Builder $query, array $origin, ?int $radius): void
    {
        [$lat, $lon] = $origin;
        $distance = 'ST_Distance_Sphere(POINT(reference_point.reference_longitude,reference_point.reference_latitude), POINT(?,?))';
        $query->leftJoin('locations as reference_point', 'reference_point.id', '=', 'listings.location_id')
            ->selectRaw("$distance AS catalog_distance", [$lon, $lat]);
        if ($radius !== null) {
            $latitude = $radius / 110.5;
            $longitude = $radius / (110.5 * cos(deg2rad(abs($lat) + $latitude)));
            $query->whereBetween('reference_point.reference_latitude', [$lat - $latitude, $lat + $latitude])
                ->whereBetween('reference_point.reference_longitude', [$lon - $longitude, $lon + $longitude])
                ->whereRaw("$distance <= ?", [$lon, $lat, $radius * 1000]);
        }
    }
}
