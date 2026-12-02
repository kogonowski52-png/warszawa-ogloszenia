<?php

namespace App\Modules\Listings;

use Illuminate\Contracts\View\View;

final class ListingController
{
    public function __invoke(string $publicId): View
    {
        return view('market.listing', ['listing' => Listing::publicCatalog()->with(['owner:id,public_id,email_verified_at', 'owner.profile:user_id,is_public'])->where('public_id', $publicId)->firstOrFail()]);
    }
}
