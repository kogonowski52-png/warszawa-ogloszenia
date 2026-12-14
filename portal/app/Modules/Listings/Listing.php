<?php

namespace App\Modules\Listings;

use App\Modules\Categories\Category;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Locations\Location;
use App\Modules\Users\CompanyProfile;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

/**
 * @property int|null $owner_id
 * @property int|null $guest_owner_id
 * @property CarbonImmutable|null $guest_verified_at
 * @property string|null $guest_terms_version
 * @property string|null $guest_contact_name
 * @property string $status
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $expires_at
 * @property int|null $company_id
 * @property int|null $company_site_id
 * @property string $publication_intent
 * @property int|null $cover_image_id
 * @property string $kind
 * @property string|null $slug
 * @property string $price_mode
 * @property int|null $price_to_grosze
 * @property string|null $product_condition
 * @property string|null $postal_code
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $visibility
 * @property string|null $phone_cipher
 * @property array<string, mixed>|null $parameters
 * @property array<string, mixed>|null $draft_data
 * @property int $progress
 * @property int $edit_version
 * @property string|null $creation_key
 * @property string $moderation_status
 * @property string|null $decision_reason
 * @property string|null $archive_reason
 * @property int $popularity
 */
final class Listing extends Model
{
    public const ACTIVE = ['published', 'reserved'];

    public const EDITABLE = ['draft', 'awaiting_payment', 'needs_changes', 'rejected', 'paused', 'published', 'reserved', 'expired', 'completed', 'archived'];

    public const STATUSES = [
        'draft' => 'Szkic', 'awaiting_payment' => 'Oczekuje na płatność', 'awaiting_moderation' => 'Oczekuje na moderację',
        'needs_changes' => 'Do poprawy', 'approved' => 'Zatwierdzone', 'published' => 'Opublikowane', 'paused' => 'Wstrzymane',
        'rejected' => 'Odrzucone', 'reserved' => 'Zarezerwowane', 'completed' => 'Zakończone', 'expired' => 'Wygasłe',
        'archived' => 'Zarchiwizowane', 'deleted' => 'Usunięte',
    ];

    protected $hidden = ['phone_cipher', 'draft_data', 'creation_key'];

    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_datetime',
            'guest_verified_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'price_grosze' => 'integer',
            'price_to_grosze' => 'integer',
            'progress' => 'integer',
            'edit_version' => 'integer',
            'draft_data' => 'array',
            'parameters' => 'array',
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

    /** @return BelongsTo<GuestOwner, $this> */
    public function guestOwner(): BelongsTo
    {
        return $this->belongsTo(GuestOwner::class, 'guest_owner_id');
    }

    /** @return BelongsTo<CompanyProfile, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_id');
    }

    /** @return HasMany<ListingImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->whereNull('deleted_at')->orderBy('position')->orderBy('id');
    }

    /** @return BelongsTo<ListingImage, $this> */
    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(ListingImage::class, 'cover_image_id')->whereNull('listing_images.deleted_at');
    }

    /** @return Builder<Listing> */
    public static function publicCatalog(bool $unlisted = false): Builder
    {
        $now = now();

        return self::query()
            ->where('catalog_active', 1)
            ->when(! $unlisted, fn (Builder $query) => $query->where('visibility', 'public'))
            ->where('published_at', '<=', $now)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(fn (Builder $query) => $query->whereHas('owner', fn (Builder $owner) => $owner->where('status', 'active'))
                ->orWhere(fn (Builder $guest) => $guest->whereNotNull('guest_verified_at')->whereHas('guestOwner',
                    fn (Builder $owner) => $owner->whereNull('claimed_user_id')->whereNotNull('email_verified_at'))))
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('location', fn (Builder $query) => $query->where('is_active', true))
            ->with(['category:id,name,slug', 'location:id,name,slug', 'coverImage']);
    }

    /** @return array<string, mixed> */
    public function working(): array
    {
        return $this->draft_data ?? $this->only(['category_id', 'kind', 'title', 'description', 'product_condition',
            'price_mode', 'price_grosze', 'price_to_grosze', 'parameters', 'location_id', 'postal_code',
            'latitude', 'longitude', 'visibility', 'phone_cipher', 'company_id', 'guest_contact_name']);
    }

    public function url(): string
    {
        return route('listing', ['publicId' => $this->public_id, 'slug' => $this->slug]);
    }

    public function priceLabel(): string
    {
        return ListingPrice::label($this->price_mode, $this->price_grosze, $this->price_to_grosze);
    }

    public function phone(): ?string
    {
        return $this->phone_cipher ? Crypt::decryptString($this->phone_cipher) : null;
    }

    public function coverUrl(): ?string
    {
        if ($this->cover_image_id && $this->coverImage?->listing_id === $this->id) {
            return $this->coverImage->url($this);
        }
        if (! is_string($this->cover_filename) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,112}\.(webp|jpe?g|png)\z/D', $this->cover_filename)) {
            return null;
        }

        return asset('media/'.$this->cover_filename);
    }
}
