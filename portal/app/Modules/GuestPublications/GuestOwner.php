<?php

namespace App\Modules\GuestPublications;

use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $email_digest
 * @property string|null $email_cipher
 * @property CarbonImmutable|null $email_verified_at
 * @property int|null $claimed_user_id
 * @property int $access_version
 */
final class GuestOwner extends Model
{
    protected $table = 'guest_publication_owners';

    protected $fillable = ['email_digest', 'email_cipher'];

    protected $hidden = ['email_digest', 'active_email_digest', 'email_cipher', 'access_version'];

    protected $attributes = ['access_version' => 1];

    protected function casts(): array
    {
        return [
            'email_cipher' => 'encrypted',
            'email_verified_at' => 'immutable_datetime',
            'claimed_at' => 'immutable_datetime',
            'access_version' => 'integer',
        ];
    }

    public static function digest(string $email): string
    {
        return hash_hmac('sha256', 'guest-publication-email|'.mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public function isAvailable(): bool
    {
        return $this->claimed_user_id === null && $this->email_cipher !== null;
    }

    public static function accountType(User|self $owner): string
    {
        return $owner instanceof User ? $owner->account_type : 'private';
    }

    /** @return array<string,int> */
    public static function key(User|self $owner, string $registered = 'owner_id'): array
    {
        return [$owner instanceof self ? 'guest_owner_id' : $registered => $owner->id];
    }

    public static function lock(User|self $actor, bool $verified = true): User|self
    {
        if ($actor instanceof User) {
            $current = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($current->isAvailable() && $current->auth_version === $actor->auth_version
                && $current->email_verified_at !== null, 403);

            return $current;
        }

        $current = self::query()->lockForUpdate()->findOrFail($actor->id);
        abort_unless($current->isAvailable() && $current->access_version === $actor->access_version
            && (! $verified || $current->email_verified_at !== null), 403);

        return $current;
    }

    public static function audit(int $owner, string $action, string $scope, ?int $user = null): void
    {
        DB::table('guest_publication_audit')->insert([
            'guest_owner_id' => $owner, 'user_id' => $user, 'action' => $action,
            'scope' => $scope, 'created_at' => now(),
        ]);
    }

    public static function ownsListing(Listing $listing, ?int $user, ?int $guest): bool
    {
        if ($guest === null) {
            return $user !== null && $listing->owner_id === $user;
        }

        return $listing->guest_owner_id === $guest || ($listing->owner_id !== null
            && self::query()->whereKey($guest)->where('claimed_user_id', $listing->owner_id)->exists());
    }
}
