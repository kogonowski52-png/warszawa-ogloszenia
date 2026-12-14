<?php

namespace App\Modules\Listings;

use App\Modules\Administration\AdminAudit;
use App\Modules\Search\SearchIndex;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class CategoryTransfer
{
    public function __construct(private CategoryRules $rules, private ListingLifecycle $lifecycle) {}

    /**
     * @param  array<string,string>  $map  Destination field => source field
     * @return array{data:array<string,mixed>,version:string,moderate:bool,quota:?int,message:string}
     */
    public function preview(Listing $listing, User $owner, int $destination, array $map): array
    {
        $current = $listing->working();
        $source = (int) $current['category_id'];
        if ($source === $destination) {
            PaidListingControl::deny('Oferta jest już w wybranej kategorii.');
        }
        if (in_array($listing->status, ['deleted', 'approved', 'awaiting_moderation'], true) || ! $owner->isAvailable()
            || ($listing->published_at !== null && $listing->draft_data !== null)) {
            PaidListingControl::deny('Najpierw zakończ otwartą rewizję lub przywróć uprawnienia właściciela.');
        }
        $from = $this->rules->definitions($source, historical: true, fresh: true);
        $to = $this->rules->definitions($destination, fresh: true);
        $data = $current;
        $data['category_id'] = $destination;
        $data['parameters'] = $this->attributes($current['parameters'] ?? [], $from, $to, $map);
        $projected = clone $listing;
        $projected->draft_data = $data;
        $policy = $this->rules->forListing($projected, $owner, true);
        $this->lifecycle->validateForPublication($projected, $owner, $policy, true);
        $moderate = $listing->published_at !== null && $listing->expires_at?->isFuture();
        $quota = $this->commercialScope($listing, $projected, $owner, $destination, $policy, $moderate);
        $version = hash('sha256', serialize([PaidListingControl::version($listing), $owner->auth_version, $policy, $from, $to, $data, $quota]));
        $message = $moderate ? 'Przenieś do moderacji. Termin publikacji, historia płatności i adres pozostają ważne.'
            : 'Zapisz kategorię. Publikacja nastąpi po kontroli zasad obowiązujących w kategorii docelowej.';

        return compact('data', 'version', 'moderate', 'quota', 'message');
    }

    /** @param array{data:array<string,mixed>,version:string,moderate:bool,quota:?int,message:string} $plan */
    public function apply(Listing $listing, User $actor, array $plan, string $reason, string $batch): void
    {
        $before = $listing->working();
        PaidListingControl::revision($listing, $actor, $before + ['image_ids' => $listing->images()->pluck('id')->all()]);
        $data = $plan['data'];
        $listing->category_id = $data['category_id'];
        $listing->parameters = $data['parameters'];
        if ($listing->draft_data !== null) {
            $listing->draft_data = $data;
        }
        $target = $listing->status;
        if ($plan['moderate']) {
            PaidListingControl::moderate($listing, $actor, $reason);
            $target = 'awaiting_moderation';
        } elseif ($target === 'awaiting_payment') {
            $target = 'draft';
        }
        if ($plan['quota'] !== null) {
            DB::table('listing_admin_quota_moves')->insertOrIgnore(['listing_id' => $listing->id, 'user_id' => $listing->owner_id,
                'policy_category_id' => $plan['quota'], 'expires_at' => $listing->expires_at, 'created_at' => now()]);
        }
        $listing->edit_version++;
        ListingLifecycle::event($listing, $target, 'admin.category', $actor->id, $reason);
        app(SearchIndex::class)->refresh([$listing]);
        AdminAudit::record($actor, 'listing.category.move', 'listing', $listing->public_id,
            ['from' => $before['category_id'], 'to' => $data['category_id'], 'moderation' => $plan['moderate']], $reason, $batch);
    }

    /** @param array<string,mixed> $values
     * @param  array<string,array<string,mixed>>  $from
     * @param  array<string,array<string,mixed>>  $to
     * @param  array<string,string>  $map
     * @return array<string,mixed>
     */
    private function attributes(array $values, array $from, array $to, array $map): array
    {
        $result = array_diff_key($values, $to);
        foreach ($map as $target => $source) {
            if (! isset($to[$target])) {
                PaidListingControl::deny('Kategoria docelowa nie zawiera atrybutu '.$target.'.');
            }
            if (! isset($from[$source])) {
                PaidListingControl::deny('Kategoria źródłowa nie zawiera atrybutu '.$source.'.');
            }
        }
        foreach ($to as $key => $field) {
            $reference = $map[$key] ?? $key;
            if (! array_key_exists($reference, $values)) {
                continue;
            }
            $original = $from[$reference] ?? null;
            $value = $values[$reference];
            if ($original === null || $original['type'] !== $field['type'] || ($original['unit'] ?? null) !== ($field['unit'] ?? null)) {
                PaidListingControl::deny('Niezgodny typ lub jednostka atrybutu „'.$field['name'].'”.');
            }
            $codes = match ($field['type']) {
                'select' => [$value], 'multiple' => is_array($value) ? $value : [null], 'unit' => [$value['unit'] ?? null],
                default => [],
            };
            foreach ($codes as $code) {
                if ((! is_string($code) && ! is_int($code)) || ! isset($field['options'][$code])
                    || ($original['options'][$code] ?? null) !== $field['options'][$code]) {
                    PaidListingControl::deny('Wartość atrybutu „'.$field['name'].'” nie ma zgodnego odpowiednika w słowniku docelowym.');
                }
            }
            $result[$key] = $value;
        }

        return $result;
    }

    /** @param array<string,mixed> $policy */
    private function commercialScope(Listing $listing, Listing $projected, User $owner, int $target, array $policy, bool $moderate): ?int
    {
        PaidListingControl::checkPromotionScope($listing, 'category');
        $pending = DB::table('finance_items as i')->join('finance_orders as o', 'o.id', '=', 'i.order_id')
            ->where('i.listing_id', $listing->id)->where(fn ($q) => $q
            ->where(fn ($open) => $open->whereIn('o.status', ['pending', 'verifying'])->where('o.expires_at', '>', now()))
            ->orWhereIn('o.status', ['paid', 'fulfilling', 'review']))->exists();
        if ($pending || DB::table('listing_publication_grants')->where('listing_id', $listing->id)
            ->where('category_id', '<>', $target)->whereNull('consumed_at')->whereNull('revoked_at')->where('expires_at', '>', now())->exists()) {
            PaidListingControl::deny('Otwarte zamówienie lub niewykorzystane uprawnienie dotyczy obecnej kategorii. Rozstrzygnij je w finansach.');
        }
        if (! $moderate) {
            return null;
        }
        if (PublicationRules::activeCount($listing, $owner) >= $policy['active_limit']) {
            PaidListingControl::deny('Brak miejsca w limicie aktywnych ogłoszeń kategorii docelowej.');
        }
        $cycle = PaidListingControl::cycle($listing);
        if ($cycle?->grant_id || $cycle?->credit_use_id || $policy['fee_grosze'] > 0) {
            if (! PaidListingControl::paidCycle($projected, $cycle, $policy['fee_grosze'])) {
                PaidListingControl::deny('Płatna publikacja wymaga ponownej kwalifikacji lub dopłaty. Sprawdź zamówienie, pakiet i ewentualną reklamację w finansach.');
            }

            return null;
        }
        $previousScope = $cycle->policy_category_id ?? $this->rules->forListing($listing, $owner, true)['scope'];
        if ($previousScope === $policy['scope'] || $this->counted($listing, $policy['scope'])) {
            return null;
        }
        if (PublicationRules::freeUsed($owner, $policy) >= $policy['free_per_month']) {
            PaidListingControl::deny('W kategorii docelowej wykorzystano bezpłatny limit publikacji.');
        }

        return $policy['scope'];
    }

    private function counted(Listing $listing, int $scope): bool
    {
        return DB::table('listing_admin_quota_moves')->where([
            'listing_id' => $listing->id, 'policy_category_id' => $scope, 'expires_at' => $listing->expires_at,
        ])->exists();
    }
}
