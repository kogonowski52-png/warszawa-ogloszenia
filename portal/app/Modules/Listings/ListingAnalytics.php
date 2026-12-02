<?php

namespace App\Modules\Listings;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class ListingAnalytics
{
    /** @param list<int> $listings
     * @return array<int, object>
     */
    public function totals(array $listings): array
    {
        if ($listings === []) {
            return [];
        }

        return DB::table('listing_daily_stats')->whereIn('listing_id', $listings)->groupBy('listing_id')
            ->selectRaw('listing_id, SUM(views) AS views, SUM(visitors) AS visitors, SUM(favorites) AS favorites,
                SUM(reveals) AS reveals, SUM(calls) AS calls, SUM(shares) AS shares')
            ->get()->keyBy('listing_id')->all();
    }

    public function record(Request $request, Listing $listing, string $event): void
    {
        $agent = mb_substr((string) $request->userAgent(), 0, 180);
        if ($agent === '' || preg_match('/bot|crawl|spider|preview/i', $agent) || $request->user()?->id === $listing->owner_id
            || ! in_array($event, ['views', 'favorites', 'reveals', 'calls', 'shares'], true)) {
            return;
        }
        $window = $event === 'views' ? 3600 : 86400;
        $day = now()->toDateString();
        $source = hash_hmac('sha256', $day.'|'.$request->ip(), (string) config('app.key'));
        $visitor = hash_hmac('sha256', $day.'|'.($request->user()->id ?? $request->session()->getId()), (string) config('app.key'));
        if (RateLimiter::tooManyAttempts('catalog-stats:'.$source, 120)
            || ! Cache::add("listing-stat:$event:$listing->id:$visitor", true, $window)) {
            return;
        }
        RateLimiter::hit('catalog-stats:'.$source, 3600);
        $unique = $event === 'views' && Cache::add("listing-visitor:$day:$listing->id:$visitor", true, 86400) ? 1 : 0;
        DB::statement("INSERT INTO listing_daily_stats (listing_id,day,$event,visitors,changed)
            VALUES (?,?,1,?,1) ON DUPLICATE KEY UPDATE $event = $event + 1, visitors = visitors + ?, changed = 1",
            [$listing->id, $day, $unique, $unique]);
    }

    public function rollup(int|float $deadline = PHP_INT_MAX): void
    {
        $ids = DB::table('listing_daily_stats')->where('changed', true)->select('listing_id')->distinct()->orderBy('listing_id')->limit(40)->pluck('listing_id');
        foreach ($ids as $id) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(static function () use ($id): void {
                DB::table('listing_daily_stats')->where('listing_id', $id)->where('changed', true)->update(['changed' => false]);
                $score = DB::table('listing_daily_stats')->where('listing_id', $id)->where('day', '>=', now()->subDays(30)->toDateString())
                    ->selectRaw('COALESCE(SUM(visitors + 2*favorites + 2*reveals),0) AS score')->value('score');
                DB::table('listings')->where('id', $id)->update(['popularity' => $score]);
            }, 3);
        }
        DB::table('listing_daily_stats')->where('day', '<', now()->subDays(365)->toDateString())->limit(100)->delete();
    }
}
