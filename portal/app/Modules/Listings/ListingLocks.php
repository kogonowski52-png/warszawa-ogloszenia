<?php

namespace App\Modules\Listings;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

/** Serializes publication and media limits across every listing of the same owner. */
final class ListingLocks
{
    /** @template T
     * @param  callable(Listing, User): T  $action
     * @return T
     */
    public static function change(Listing $listing, ?User $actor, callable $action): mixed
    {
        return DB::transaction(static function () use ($listing, $actor, $action) {
            $owner = User::query()->lockForUpdate()->findOrFail($listing->owner_id);
            $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);
            if ($actor !== null) {
                abort_unless($owner->id === $actor->id && $owner->isAvailable()
                    && $owner->auth_version === $actor->auth_version && $owner->email_verified_at !== null, 403);
            }

            return $action($current, $owner);
        }, 3);
    }
}
