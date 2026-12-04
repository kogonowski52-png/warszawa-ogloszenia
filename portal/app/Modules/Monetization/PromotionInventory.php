<?php

namespace App\Modules\Monetization;

use Illuminate\Database\Eloquent\Builder as Eloquent;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PromotionInventory
{
    /** Filter organic candidates with the same query before loading promoted results. */
    public static function select(Eloquent|Builder $matching, string $resource, array $surfaces, array $categories = [], array $locations = []): Collection
    {
        $limit = min(4, max(0, (int) (Monetization::settings()['slots'][$surfaces[0]] ?? 3)));
        if ($limit === 0) {
            return collect();
        }
        $target = $resource === 'listings' ? 'listing_id' : 'company_id';
        $alias = $resource === 'listings' ? 'listings' : 'c';
        $seed = (int) hexdec(substr(hash('sha256', $resource.':'.implode(',', $surfaces).':'.intdiv(now()->timestamp, 300)), 0, 8));
        $base = DB::table('mon_promotion_slots as s')->join('mon_promotions as p', 'p.id', '=', 's.promotion_id')
            ->whereIn('s.surface', $surfaces)->whereNotNull('p.'.$target)
            ->when($categories !== [], fn ($q) => $q->whereIn('s.category_id', $categories))
            ->when($locations !== [], fn ($q) => $q->whereIn('s.location_id', $locations))
            ->where('p.state', 'running')->where('p.starts_at', '<=', now())->where('p.ends_at', '>', now())
            ->orderBy('s.rotation')->orderBy('s.promotion_id')->select('p.id', 'p.public_id', 'p.variant', 'p.authority_id', 's.surface', 'p.'.$target);
        $candidates = (clone $base)->where('s.rotation', '>=', $seed)->limit(64)->get();
        if ($candidates->count() < 32) {
            $candidates = $candidates->concat((clone $base)->where('s.rotation', '<', $seed)->limit(64)->get());
        }
        if ($candidates->isEmpty()) {
            return collect();
        }
        $matched = (clone $matching)->whereIn($alias.'.id', $candidates->pluck($target)->unique())
            ->get()->keyBy('id');

        return $candidates->filter(fn (stdClass $row): bool => isset($matched[$row->{$target}])
                && (int) $matched[$row->{$target}]->owner_id === (int) $row->authority_id)
            ->unique($target)->take($limit)->map(fn (stdClass $row): array => ['item' => $matched[$row->{$target}], 'promo' => $row])->values();
    }

    public static function highlights(iterable $ids): Collection
    {
        return DB::table('mon_promotions as p')->join('mon_promotion_slots as s', 's.promotion_id', '=', 'p.id')
            ->join('listings as l', 'l.id', '=', 'p.listing_id')->where('l.status', 'published')->whereColumn('l.owner_id', 'p.authority_id')
            ->whereIn('p.listing_id', $ids)->where('s.surface', 'highlight')->where('p.state', 'running')
            ->where('p.starts_at', '<=', now())->where('p.ends_at', '>', now())->orderBy('p.id')
            ->get(['p.id', 'p.listing_id', 'p.public_id', 'p.variant', 's.surface'])->keyBy('listing_id');
    }
}
