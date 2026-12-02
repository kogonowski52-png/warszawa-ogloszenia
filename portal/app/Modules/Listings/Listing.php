<?php

namespace App\Modules\Listings;

use App\Modules\Categories\Category;
use App\Modules\Locations\Location;
use App\Modules\Users\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Listing extends Model
{
    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'price_grosze' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return Builder<Listing> */
    public static function publicCatalog(): Builder
    {
        $now = now();

        return self::query()
            ->where('status', 'published')
            ->where('published_at', '<=', $now)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->whereHas('owner', fn (Builder $query) => $query->where('status', 'active'))
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('location', fn (Builder $query) => $query->where('is_active', true))
            ->with(['category:id,name,slug', 'location:id,name,slug']);
    }

    public function priceLabel(): string
    {
        if ($this->price_grosze === null) {
            return 'Do uzgodnienia';
        }

        $whole = number_format(intdiv($this->price_grosze, 100), 0, ',', ' ');
        $fraction = $this->price_grosze % 100;

        return $whole.($fraction === 0 ? '' : ','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT)).' zł';
    }

    public function coverUrl(): ?string
    {
        if (! is_string($this->cover_filename) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,112}\.(webp|jpe?g|png)\z/D', $this->cover_filename)) {
            return null;
        }

        return asset('media/'.$this->cover_filename);
    }
}
