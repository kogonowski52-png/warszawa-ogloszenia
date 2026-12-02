<?php

namespace App\Modules\Users;

use App\Modules\Listings\Listing;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PublicProfileController
{
    public function show(string $publicId): View
    {
        $user = $this->published($publicId);
        $catalog = Listing::publicCatalog()->where('owner_id', $user->id);

        return view('market.profile', ['user' => $user, 'count' => (clone $catalog)->count(), 'listings' => $catalog->latest('published_at')->latest('id')->simplePaginate(12)]);
    }

    public function avatar(string $publicId, ProfileImages $images): BinaryFileResponse
    {
        return $images->display($this->published($publicId)->profile?->avatar_key);
    }

    private function published(string $publicId): User
    {
        return User::query()->select('id', 'public_id', 'name', 'account_type', 'created_at')
            ->where('public_id', $publicId)->where('status', 'active')->whereNotNull('email_verified_at')
            ->whereHas('profile', static fn ($query) => $query->where('is_public', true))
            ->with(['profile' => static fn ($query) => $query->select('user_id', 'location_id', 'bio', 'avatar_key', 'show_location'), 'profile.location:id,name'])
            ->firstOrFail();
    }
}
