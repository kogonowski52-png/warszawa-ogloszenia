<?php

namespace App\Modules\Listings;

use App\Modules\Users\User;

final class ListingPolicy
{
    public function manage(User $user, Listing $listing): bool
    {
        return (int) $listing->owner_id === (int) $user->getKey();
    }
}
