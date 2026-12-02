<?php

namespace App\Modules\Listings;

use App\Modules\Identity\AccountTokens;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class ListingMaintenance
{
    public function __construct(private ListingMedia $media, private ListingAnalytics $analytics) {}

    public function tick(int|float $deadline = PHP_INT_MAX): void
    {
        $now = now();
        $rows = Listing::query()->whereIn('status', Listing::ACTIVE)->where('expires_at', '<=', $now)
            ->orderBy('expires_at')->limit(30)->get();
        foreach ($rows as $listing) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            ListingLocks::change($listing, null, static function (Listing $current, User $owner): void {
                if (in_array($current->status, Listing::ACTIVE, true) && $current->expires_at?->isPast()) {
                    ListingLifecycle::event($current, 'expired', 'expire', reason: 'Koniec okresu publikacji.');
                    if ($owner->isAvailable()) {
                        AccountTokens::notify($owner->email, 'Ogłoszenie wygasło', 'W panelu Moje ogłoszenia sprawdzisz zasady odnowienia.');
                    }
                }
            });
        }
        $warning = Listing::query()->whereIn('status', Listing::ACTIVE)->whereBetween('expires_at', [$now, $now->copy()->addDays(2)])
            ->whereNotExists(static function ($query): void {
                $query->selectRaw('1')->from('listing_events')->whereColumn('listing_events.listing_id', 'listings.id')
                    ->whereRaw("listing_events.event_key = CONCAT('expiry:', listings.id, ':', FLOOR(UNIX_TIMESTAMP(listings.expires_at)))");
            })->orderBy('expires_at')->limit(25)->get();
        foreach ($warning as $listing) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            ListingLocks::change($listing, null, static function (Listing $current, User $owner): void {
                $ends = $current->expires_at;
                if ($ends === null || ! in_array($current->status, Listing::ACTIVE, true) || $ends->isPast() || $ends->gt(now()->addDays(2))) {
                    return;
                }
                $key = 'expiry:'.$current->id.':'.$ends->timestamp;
                if (DB::table('listing_events')->where('event_key', $key)->exists()) {
                    return;
                }
                ListingLifecycle::event($current, $current->status, 'expiry.warning', key: $key);
                if ($owner->isAvailable()) {
                    AccountTokens::notify($owner->email, 'Ogłoszenie wkrótce wygaśnie', 'Termin publikacji i dostępne działania znajdziesz w panelu konta.');
                }
            });
        }
        $this->analytics->rollup($deadline);
        $this->media->prune($deadline);
        DB::table('listing_imports')->where('created_at', '<', $now->copy()->subDay())->limit(30)->delete();
    }
}
