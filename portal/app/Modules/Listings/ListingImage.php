<?php

namespace App\Modules\Listings;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $listing_id
 * @property string $file_key
 * @property string $digest
 * @property int $bytes
 * @property int $width
 * @property int $height
 * @property int $position
 * @property string|null $deleted_at
 */
final class ListingImage extends Model
{
    public $timestamps = false;

    public function url(Listing $listing, int $size = 360, bool $public = true): string
    {
        return route($public ? 'listing.image' : ($listing->guest_owner_id ? 'guest.listing.image.private' : 'listings.image.private'), [$listing->public_id, $this->id, $size]);
    }

    public function srcset(Listing $listing): string
    {
        $values = [];
        foreach (config('listings.media.sizes') as $size) {
            $width = max(1, (int) round($this->width * min(1.0, $size / max($this->width, $this->height))));
            $values[$width] ??= $this->url($listing, $size).' '.$width.'w';
        }

        return implode(', ', $values);
    }
}
