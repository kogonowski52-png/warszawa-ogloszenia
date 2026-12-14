<?php

namespace App\Modules\Listings;

use App\Modules\Monetization\Credits;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class PublicationRules
{
    public function __construct(private CategoryRules $categories) {}

    /** @return array{policy: array<string, mixed>, result: string, grant: int|null, credit: object|null} */
    public function evaluate(Listing $listing, User $owner, bool $locked = false): array
    {
        $data = $listing->working();
        $category = (int) $data['category_id'];
        $kind = (string) $data['kind'];
        $policy = $this->categories->forListing($listing, $owner, $locked);
        $purpose = $listing->publication_intent ?? 'publication';
        $base = ['policy' => $policy, 'grant' => null, 'credit' => null];
        if (! $owner->isAvailable() || ! $owner->email_verified_at || ! in_array($kind, $policy['allowed'], true)) {
            return $base + ['result' => 'unavailable'];
        }
        $active = self::activeCount($listing, $owner);
        if ($active >= $policy['active_limit']) {
            return $base + ['result' => 'limit'];
        }
        // Every publication still counts for the active limit. A renewal or an edit consumes a new cycle.
        $free = self::freeUsed($owner, $policy);
        if ($policy['fee_grosze'] === 0 && $free < $policy['free_per_month']) {
            return $base + ['result' => 'free'];
        }
        $grant = DB::table('listing_publication_grants')->where([
            'user_id' => $owner->id, 'listing_id' => $listing->id, 'category_id' => $category, 'kind' => $kind,
        ])->whereNull('consumed_at')->whereNull('revoked_at')->where('expires_at', '>', now())
            ->where(fn ($query) => $query->where('purpose', $purpose)->orWhere(fn ($legacy) => $legacy->where('purpose', 'any')
                ->where('amount_grosze', '>=', max(1, (int) $policy['fee_grosze']))))
            ->orderBy('expires_at')->orderBy('id')->when($locked, fn ($query) => $query->lockForUpdate())->value('id');

        if ($grant) {
            return array_replace($base, ['result' => 'grant', 'grant' => (int) $grant]);
        }
        $credit = Credits::eligible($listing, $owner->id, 'publication', $locked, $active)->first();

        return array_replace($base, ['result' => $credit ? 'grant' : 'payment', 'credit' => $credit]);
    }

    public static function activeCount(Listing $listing, User $owner): int
    {
        return Listing::query()->where('owner_id', $owner->id)->whereKeyNot($listing->id)->whereIn('status', Listing::ACTIVE)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();
    }

    /** @param array<string,mixed> $policy */
    public static function freeUsed(User $owner, array $policy): int
    {
        $since = now()->subDays($policy['quota_days'] ?? 30);
        $scope = ['user_id' => $owner->id, 'policy_category_id' => $policy['scope']];

        return DB::table('listing_publications')->where($scope)->whereNull('grant_id')->whereNull('credit_use_id')->where('created_at', '>=', $since)->count()
            + DB::table('listing_admin_quota_moves')->where($scope)->where('created_at', '>=', $since)->count();
    }

    public static function label(string $result): string
    {
        return match ($result) {
            'free' => 'Bezpłatna publikacja',
            'grant' => 'Dostępne uprawnienie do publikacji',
            'payment' => 'Do publikacji potrzebujesz uprawnienia dla tego ogłoszenia.',
            'limit' => 'Osiągnięto limit aktywnych ogłoszeń.',
            default => 'Wybrany wariant jest chwilowo niedostępny.',
        };
    }
}
