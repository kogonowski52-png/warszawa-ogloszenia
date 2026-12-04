<?php

namespace App\Modules\Listings;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class PublicationRules
{
    public function __construct(private CategoryRules $categories) {}

    /** @return array{policy: array<string, mixed>, result: string, grant: int|null} */
    public function evaluate(Listing $listing, User $owner, bool $locked = false): array
    {
        $data = $listing->working();
        $category = (int) $data['category_id'];
        $kind = (string) $data['kind'];
        $policy = $this->categories->policy($category, $kind, $owner->account_type, $locked);
        $base = ['policy' => $policy, 'grant' => null];
        if (! $owner->isAvailable() || ! $owner->email_verified_at || ! in_array($kind, $policy['allowed'], true)) {
            return $base + ['result' => 'unavailable'];
        }
        $active = Listing::query()->where('owner_id', $owner->id)->whereKeyNot($listing->id)->whereIn('status', Listing::ACTIVE)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();
        if ($active >= $policy['active_limit']) {
            return $base + ['result' => 'limit'];
        }
        // Every publication still counts for the active limit. A renewal or an edit consumes a new cycle.
        $free = DB::table('listing_publications')->where('user_id', $owner->id)->where('policy_category_id', $policy['scope'])
            ->whereNull('grant_id')->where('created_at', '>=', now()->subDays(30))->count();
        if ($policy['fee_grosze'] === 0 && $free < $policy['free_per_month']) {
            return $base + ['result' => 'free'];
        }
        $grant = DB::table('listing_publication_grants')->where([
            'user_id' => $owner->id, 'listing_id' => $listing->id, 'category_id' => $category, 'kind' => $kind,
        ])->whereNull('consumed_at')->whereNull('revoked_at')->where('expires_at', '>', now())
            ->where('amount_grosze', '>=', max(1, (int) $policy['fee_grosze']))
            ->orderBy('expires_at')->orderBy('id')->when($locked, fn ($query) => $query->lockForUpdate())->value('id');

        return $grant ? ['policy' => $policy, 'result' => 'grant', 'grant' => (int) $grant] : $base + ['result' => 'payment'];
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
