<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Listings\ListingPrice;
use App\Modules\Search\SearchText;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use stdClass;

final class RequestCatalog
{
    public const STATES = ['active' => 'Przyjmuje oferty', 'selected' => 'Wybrano wykonawcę', 'in_progress' => 'W realizacji',
        'completed' => 'Ukończone', 'closed' => 'Zamknięte dla ofert'];

    public function __construct(private CatalogTree $tree, private SearchText $search) {}

    public function query(Request $request, ?stdClass $category = null, ?stdClass $place = null): Builder
    {
        $criteria = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|integer',
            'place' => 'nullable|integer', 'radius' => ['nullable', Rule::in($this->tree->radii())],
            'from' => 'nullable|string|max:18', 'to' => 'nullable|string|max:18', 'term' => ['nullable', Rule::in(array_keys(RequestData::SCHEDULES))],
            'added' => 'nullable|in:1,7,30', 'state' => ['nullable', Rule::in(array_keys(self::STATES))],
            'photos' => 'nullable|boolean', 'remote' => 'nullable|boolean', 'offers' => 'nullable|in:none,1-3,4+',
            'sort' => 'nullable|in:newest,closing,budget', 'view' => 'nullable|in:grid,list,map', 'page' => 'nullable|integer|min:1|max:1000']);
        $query = self::listing();
        $categoryId = (int) ($category->id ?? $criteria['category'] ?? 0);
        if ($categoryId > 0) {
            $query->whereIn('j.category_id', $this->tree->descendants('category', $categoryId));
        }
        $placeId = (int) ($place->id ?? $criteria['place'] ?? 0);
        if ($placeId > 0) {
            $this->place($query, $placeId, (int) ($criteria['radius'] ?? 0));
        }
        $phrase = $this->search->booleanQuery($this->search->groups($criteria['q'] ?? ''));
        if ($phrase !== '') {
            $query->whereRaw('MATCH(j.title,j.search_text) AGAINST (? IN BOOLEAN MODE)', [$phrase]);
        }
        foreach (['from' => ['budget_public_high', '>='], 'to' => ['budget_public_low', '<=']] as $column => [$field, $operator]) {
            if (isset($criteria[$column]) && ($amount = ListingPrice::parse($criteria[$column])) !== null) {
                $query->where('j.'.$field, $operator, $amount);
            }
        }
        if (isset($criteria['term'])) {
            $query->where('j.schedule', $criteria['term']);
        }
        if (isset($criteria['added'])) {
            $query->where('j.published_at', '>=', now()->subDays((int) $criteria['added']));
        }
        if (isset($criteria['state'])) {
            $query->where('j.state', $criteria['state']);
        }
        if (! empty($criteria['photos'])) {
            $query->whereNotNull('j.public_cover');
        }
        if (! empty($criteria['remote'])) {
            $query->where('j.remote_work', true);
        }
        if (isset($criteria['offers'])) {
            match ($criteria['offers']) {
                'none' => $query->where('j.offer_count', 0),
                '1-3' => $query->whereBetween('j.offer_count', [1, 3]),
                default => $query->where('j.offer_count', '>=', 4),
            };
        }
        match ($criteria['sort'] ?? 'newest') {
            'closing' => $query->orderBy('j.closes_at'),
            'budget' => $query->orderByDesc('j.budget_public_high'),
            default => $query->orderByDesc('j.published_at'),
        };

        return $query->orderByDesc('j.id');
    }

    public static function listing(): Builder
    {
        return RequestData::publicQuery()->leftJoin('categories as c', 'c.id', '=', 'j.category_id')
            ->leftJoin('locations as l', 'l.id', '=', 'j.location_id')
            ->select(['j.public_id', 'j.title', 'j.slug', 'j.schedule', 'j.state', 'j.budget_public_low', 'j.budget_public_high',
                'j.public_cover', 'j.lat', 'j.lng', 'j.offer_count', 'j.published_at', 'j.closes_at', 'j.remote_work',
                'c.name as category_name', 'l.name as location_name'])
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(j.public_data,'$.budget.mode')) as budget_mode");
    }

    /** @return array<string,Collection> */
    public static function homeTopics(): array
    {
        return Cache::remember('jobs.home-topics', 45, static function (): array {
            $recent = RequestData::publicQuery()->where('j.state', 'active')->latest('j.published_at')->orderByDesc('j.id')
                ->limit(450)->select('j.category_id', 'j.location_id');
            $top = static function (string $column, string $table) use ($recent) {
                return DB::query()->fromSub(clone $recent, 'recent')->join("$table as t", 't.id', '=', "recent.$column")
                    ->where('t.is_active', true)->select('t.name', 't.slug', 't.id')->selectRaw('COUNT(*) AS total')
                    ->groupBy('t.id', 't.name', 't.slug')->orderByDesc('total')->orderBy('t.name')->limit(8)->get();
            };

            return ['specialties' => $top('category_id', 'categories'), 'places' => $top('location_id', 'locations')];
        });
    }

    private function place(Builder $query, int $id, int $radius): void
    {
        $origin = $this->tree->nodes('location')->get($id);
        if ($radius === 0 || ! isset($origin->reference_latitude, $origin->reference_longitude)) {
            $query->whereIn('j.location_id', $this->tree->descendants('location', $id));

            return;
        }
        $lat = (float) $origin->reference_latitude;
        $lng = (float) $origin->reference_longitude;
        $dy = $radius / 110;
        $dx = $radius / (110 * max(0.1, cos(deg2rad($lat))));
        $query->whereBetween('j.lat', [$lat - $dy, $lat + $dy])->whereBetween('j.lng', [$lng - $dx, $lng + $dx])
            ->whereRaw('ST_Distance_Sphere(POINT(j.lng,j.lat),POINT(?,?)) <= ?', [$lng, $lat, $radius * 1000]);
    }
}
