<?php

namespace App\Modules\Listings;

use Illuminate\Contracts\View\View;

final class ListingController
{
    public function __invoke(string $publicId): View
    {
        return view('market.listing', ['listing' => Listing::publicCatalog()->where('public_id', $publicId)->firstOrFail()]);
    }
}
