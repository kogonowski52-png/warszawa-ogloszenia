<?php

namespace App\Modules\Listings;

use App\Modules\Administration\AdminAudit;
use App\Modules\Monetization\Credits;
use App\Modules\Search\SearchIndex;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class PaidListingControl
{
    public const ACTIONS = ['suspend' => 'Wstrzymaj', 'hide' => 'Ukryj', 'archive' => 'Archiwizuj', 'resume' => 'Przywróć widoczność',
        'location' => 'Zmień lokalizację i skieruj do moderacji', 'review' => 'Skieruj do ponownej moderacji',
        'release' => 'Zdejmij blokadę do dalszej edycji'];

    public const STATES = ['suspended' => 'Wstrzymane', 'hidden' => 'Ukryte', 'archived' => 'Zarchiwizowane administracyjnie',
        'review' => 'Ponowna moderacja', 'cleared' => 'Bez blokady administracyjnej'];

    public function __construct(private CategoryRules $rules, private ListingLifecycle $lifecycle) {}

    public static function state(int $id): ?stdClass
    {
        return DB::table('listing_admin_controls')->where('listing_id', $id)->where('state', '<>', 'cleared')->first();
    }

    public static function guard(Listing $listing): void
    {
        if (self::state($listing->id) !== null) {
            self::deny('Sprawa widoczności jest w administracji. Otwórz zgłoszenie pomocy, jeżeli potrzebujesz wyjaśnienia.');
        }
    }

    public static function actor(User $actor, Listing $listing): void
    {
        $current = User::query()->findOrFail($actor->id);
        abort_unless($current->auth_version === $actor->auth_version && $current->email_verified_at && $current->isAvailable()
            && $current->can('portal-admin') && $current->can('listings.manage') && $current->can('listings.control')
            && $current->id !== $listing->owner_id, 403);
    }

    public static function version(Listing $listing): string
    {
        return hash('sha256', serialize([$listing->getRawOriginal(), self::state($listing->id)]));
    }

    public function change(Listing $listing, User $actor, string $action, string $reason, string $version, ?int $location): void
    {
        DB::transaction(function () use ($listing, $actor, $action, $reason, $version, $location): void {
            DB::table('catalog_settings')->where('id', 1)->sharedLock()->firstOrFail(['id']);
            ListingLocks::change($listing, null, function (Listing $current, User|GuestOwner $owner) use ($actor, $action, $reason, $version, $location): void {
                self::actor($actor, $current);
                if (! hash_equals(self::version($current), $version)) {
                    self::deny('Ogłoszenie zmieniło się po otwarciu widoku. Odśwież formularz.');
                }
                abort_unless($current->published_at !== null && $current->status !== 'deleted', 409);
                $held = self::state($current->id);
                $fields = ['previous_status' => $current->status, 'previous_location' => $current->location_id];
                if ($action === 'resume') {
                    if ($held?->resume_status === null || $held->review_required || ! in_array($current->moderation_status, ['approved', 'automatic'], true)
                        || $current->draft_data !== null) {
                        self::deny('Wymagane jest zakończenie moderacji bieżącej wersji albo zwykła publikacja nowej rewizji.');
                    }
                    $this->continuation($current, $owner);
                    $this->lifecycle->validateForPublication($current, $owner, $this->rules->forListing($current, $owner, true), true);
                    self::hold($current, $actor, 'cleared', $reason);
                    $target = $held->resume_status;
                } elseif ($action === 'release') {
                    if ($held === null || ($current->expires_at?->isFuture() && ! in_array($current->status, ['rejected', 'needs_changes'], true))) {
                        self::deny('Przy ważnej publikacji użyj wznowienia po moderacji. Edycję przywrócisz po zwrocie do poprawy albo wygaśnięciu.');
                    }
                    self::hold($current, $actor, 'cleared', $reason);
                    $target = in_array($current->status, ['rejected', 'needs_changes', 'archived'], true) ? $current->status : 'expired';
                } elseif (in_array($action, ['location', 'review'], true)) {
                    if ($current->draft_data !== null || ! $current->expires_at?->isFuture()) {
                        self::deny('Oferta ma nieopublikowany szkic lub zakończony okres. Zweryfikuj ją w zwykłym obiegu publikacji.');
                    }
                    if ($action === 'location') {
                        self::checkPromotionScope($current, 'location');
                        if ($location === (int) $current->location_id) {
                            self::deny('Wybierz inną lokalizację.');
                        }
                        self::revision($current, $actor, $current->working());
                        $current->forceFill(['location_id' => $location, 'postal_code' => null, 'latitude' => null, 'longitude' => null]);
                    }
                    $this->lifecycle->validateForPublication($current, $owner, $this->rules->forListing($current, $owner, true), true);
                    self::moderate($current, $actor, $reason);
                    $target = 'awaiting_moderation';
                } else {
                    $state = ['suspend' => 'suspended', 'hide' => 'hidden', 'archive' => 'archived'][$action];
                    self::hold($current, $actor, $state, $reason, (bool) ($held->review_required ?? false));
                    $target = $state === 'archived' ? 'archived' : 'paused';
                }
                $current->edit_version++;
                ListingLifecycle::event($current, $target, 'admin.'.$action, $actor->id, $reason);
                app(SearchIndex::class)->refresh([$current]);
                AdminAudit::record($actor, 'listing.control.'.$action, 'listing', $current->public_id,
                    $fields + ['status' => $target, 'location' => $current->location_id], $reason);
            });
        }, 3);
    }

    public function continuation(Listing $listing, User|GuestOwner $owner): void
    {
        $policy = $this->rules->forListing($listing, $owner, true);
        if (! $listing->expires_at?->isFuture()) {
            self::deny('Kupiony okres zakończył się. Użyj rozliczenia lub zwykłego odnowienia według cennika.');
        }
        if (! $owner->isAvailable() || ! $owner->email_verified_at
            || ! in_array($listing->working()['kind'], $policy['allowed'], true)
            || (($listing->company_site_id || $listing->company_id) && ! Credits::company($listing, $owner->id))) {
            self::deny('Właściciel, firma lub typ ogłoszenia utraciły kwalifikację do publikacji.');
        }
        if (PublicationRules::activeCount($listing, $owner) >= $policy['active_limit']) {
            self::deny('Właściciel wykorzystał limit aktywnych ogłoszeń w tej kategorii.');
        }
        if ($listing->moderation_status === 'automatic' && $policy['moderated']) {
            self::deny('Aktualna polityka kategorii wymaga ponownej moderacji.');
        }
        $cycle = self::cycle($listing);
        if (($cycle?->grant_id || $cycle?->credit_use_id || $policy['fee_grosze'] > 0) && ! self::paidCycle($listing, $cycle, $policy['fee_grosze'])) {
            self::deny('Bieżące świadczenie nie pokrywa tej publikacji. Przekaż sprawę do finansów do ponownej kwalifikacji.');
        }
    }

    public static function cycle(Listing $listing): ?stdClass
    {
        return DB::table('listing_publications')->where('listing_id', $listing->id)
            ->where('expires_at', $listing->expires_at)->where('expires_at', '>', now())->latest('id')->first();
    }

    public static function paidCycle(Listing $listing, ?stdClass $cycle, int $fee): bool
    {
        $category = (int) $listing->working()['category_id'];
        if ($cycle?->grant_id) {
            $grant = DB::table('listing_publication_grants')->where('id', $cycle->grant_id)->whereNull('revoked_at')->first();

            return $grant !== null && $grant->category_id === $category && $grant->amount_grosze >= $fee
                && ! self::closedPurchase($grant->finance_item_id);
        }
        if ($cycle?->credit_use_id) {
            $credit = DB::table('mon_credit_uses as u')->join('mon_credits as c', 'c.id', '=', 'u.credit_id')
                ->where('u.id', $cycle->credit_use_id)->whereNull('c.revoked_at')->first(['c.category_id', 'c.options', 'c.finance_item_id', 'c.company_id']);
            if ($credit === null || self::closedPurchase($credit->finance_item_id)
                || ($credit->company_id !== null && $credit->company_id !== Credits::company($listing, $listing->owner_id))) {
                return false;
            }
            $ancestors = [];
            while ($category > 0 && count($ancestors) < 12 && ! in_array($category, $ancestors, true)) {
                $ancestors[] = $category;
                $category = (int) DB::table('categories')->where('id', $category)->value('parent_id');
            }
            $offered = json_decode($credit->options, true, flags: JSON_THROW_ON_ERROR)['categories'] ?? [];

            return ($credit->category_id === null || in_array($credit->category_id, $ancestors, true))
                && ($offered === [] || array_intersect($offered, $ancestors) !== []);
        }

        return false;
    }

    private static function closedPurchase(?int $item): bool
    {
        return $item !== null && DB::table('finance_items as i')->join('finance_orders as o', 'o.id', '=', 'i.order_id')
            ->where('i.id', $item)->where(static fn ($q) => $q->whereIn('o.status', ['refunded', 'review', 'cancelled'])
            ->orWhereExists(static fn ($claim) => $claim->selectRaw('1')->from('finance_claims as f')
                ->whereColumn('f.order_id', 'o.id')->whereIn('f.state', ['open', 'review'])))->exists();
    }

    public static function checkPromotionScope(Listing $listing, string $surface): void
    {
        $promotions = DB::table('mon_promotions')->where('listing_id', $listing->id)
            ->whereIn('state', ['running', 'scheduled', 'pending_review', 'paused', 'review'])
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereIn('variant', [$surface, 'combo'])->exists();
        if ($promotions) {
            self::deny('Wykupiona promocja obejmuje obecną kategorię lub lokalizację. Najpierw przekaż świadczenie do indywidualnej weryfikacji finansowej.');
        }
    }

    public static function moderate(Listing $listing, User $actor, string $reason): void
    {
        self::hold($listing, $actor, 'review', $reason, true);
        $listing->moderation_status = 'pending';
        $listing->decision_reason = null;
        $version = $listing->working();
        $version['phone_shared'] = ! empty($version['phone_cipher']);
        unset($version['phone_cipher']);
        $version['image_ids'] = $listing->images()->pluck('id')->all();
        self::revision($listing, $actor, $version);
    }

    /** @param array<string,mixed> $snapshot */
    public static function revision(Listing $listing, User $actor, array $snapshot): void
    {
        unset($snapshot['phone_cipher']);
        $number = (int) DB::table('listing_revisions')->where('listing_id', $listing->id)->max('revision');
        DB::table('listing_revisions')->insert(['listing_id' => $listing->id, 'actor_id' => $actor->id, 'revision' => $number + 1,
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    public static function hold(Listing $listing, User $actor, string $state, string $reason, bool $moderate = false): void
    {
        $resume = self::state($listing->id)?->resume_status;
        $resume ??= in_array($listing->status, Listing::ACTIVE, true) ? $listing->status : ($listing->expires_at?->isFuture() ? 'published' : null);
        DB::table('listing_admin_controls')->updateOrInsert(['listing_id' => $listing->id], [
            'state' => $state, 'resume_status' => $resume, 'review_required' => $moderate, 'reason' => $reason,
            'changed_by' => $actor->id, 'updated_at' => now(),
        ]);
    }

    public static function deny(string $message): never
    {
        throw ValidationException::withMessages(['listing' => $message]);
    }
}
