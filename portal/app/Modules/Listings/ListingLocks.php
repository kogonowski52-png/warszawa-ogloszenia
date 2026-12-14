<?php

namespace App\Modules\Listings;

use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

/** Serializes publication and media limits across every listing of the same owner. */
final class ListingLocks
{
    /** @template T
     * @param  callable(Listing, User|GuestOwner): T  $action
     * @return T
     */
    public static function change(Listing $listing, User|GuestOwner|null $actor, callable $action): mixed
    {
        return DB::transaction(static function () use ($listing, $actor, $action) {
            $owner = $listing->guest_owner_id === null
                ? User::query()->lockForUpdate()->findOrFail($listing->owner_id)
                : GuestOwner::query()->lockForUpdate()->findOrFail($listing->guest_owner_id);
            $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);
            abort_unless($current->owner_id === $listing->owner_id && $current->guest_owner_id === $listing->guest_owner_id, 409);
            if ($actor !== null) {
                abort_unless($owner::class === $actor::class && $owner->id === $actor->id && $owner->isAvailable(), 403);
                if ($owner instanceof GuestOwner && $actor instanceof GuestOwner) {
                    abort_unless($owner->access_version === $actor->access_version
                        && ($listing->guest_verified_at === null) === ($current->guest_verified_at === null), 403);
                }
                if ($owner instanceof User && $actor instanceof User) {
                    abort_unless($owner->auth_version === $actor->auth_version && $owner->email_verified_at !== null, 403);
                }
            }

            return $action($current, $owner);
        }, 3);
    }
}
