<?php

namespace App\Modules\Monetization;

use App\Modules\Companies\CompanyData;
use App\Modules\Finance\Finance;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PaidListingControl;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Promotions
{
    public const LABELS = [
        'bump' => 'Podbicie', 'highlight' => 'Wyróżnienie', 'search' => 'Wyniki wyszukiwania',
        'category' => 'Kategoria', 'location' => 'Lokalizacja', 'home' => 'Strona główna', 'combo' => 'Promocja łączona',
        'directory' => 'Katalog firm', 'specialty' => 'Specjalizacja', 'company_location' => 'Okolica firmy',
        'company_home' => 'Strona główna', 'service' => 'Usługa firmy',
    ];

    public const STATES = [
        'pending_review' => 'Oczekuje na dostępność', 'scheduled' => 'Zaplanowana', 'running' => 'Aktywna',
        'paused' => 'Wstrzymana', 'ended' => 'Zakończona', 'cancelled' => 'Anulowana',
        'review' => 'Wymaga rozliczenia', 'refunded' => 'Zwrócona',
    ];

    private const MUTABLE = ['pending_review', 'scheduled', 'running', 'paused'];

    public static function create(string $source, int|GuestOwner $owner, ?Listing $listing, ?stdClass $site, string $variant, int $hours,
        ?string $requested, ?int $item = null, ?int $use = null, ?int $entry = null): int
    {
        $now = now();
        $id = DB::table('mon_promotions')->insertGetId([
            'public_id' => (string) Str::ulid(), 'source_key' => $source,
            'authority_id' => $owner instanceof GuestOwner ? null : $owner, 'guest_owner_id' => $owner instanceof GuestOwner ? $owner->id : null,
            'listing_id' => $listing?->id, 'company_id' => $listing ? null : $site?->id,
            'variant' => $variant, 'entry_id' => $entry, 'duration_hours' => $hours, 'state' => 'pending_review', 'requested_at' => $requested,
            'finance_item_id' => $item, 'credit_use_id' => $use, 'created_at' => $now, 'next_check_at' => $now,
        ]);
        Monetization::audit('promotion.created', $owner instanceof GuestOwner ? null : $owner, $id, ['kind' => $variant]);
        self::refresh(DB::table('mon_promotions')->where('id', $id)->firstOrFail());

        return $id;
    }

    /** Called under a listing or company lock. The clock comes from the approved public target. */
    private static function refresh(stdClass $promo): void
    {
        $now = now();
        $row = DB::table('mon_promotions')->where('id', $promo->id)->lockForUpdate()->firstOrFail();
        if (! in_array($row->state, self::MUTABLE, true)) {
            return;
        }
        if ($row->state === 'running' && $row->ends_at && Carbon::parse($row->ends_at)->lte($now)) {
            self::transition($row, 'ended');

            return;
        }
        $hold = $row->listing_id ? PaidListingControl::state($row->listing_id) : null;
        if ($hold !== null) {
            DB::table('mon_promotion_slots')->where('promotion_id', $row->id)->delete();
            if ($row->ends_at && Carbon::parse($row->ends_at)->lte($now)) {
                self::transition($row, 'ended');
            } elseif (! ($row->state === 'paused' && $row->next_check_at === null)) {
                // Administrative restrictions interrupt delivery without stopping the purchased calendar.
                DB::table('mon_promotions')->where('id', $row->id)->update(['next_check_at' => $row->ends_at ?? $now->copy()->addMinutes(10)]);
            }

            return;
        }
        $target = self::target($row);
        if (! $target) {
            $state = $row->listing_id ? Listing::query()->whereKey($row->listing_id)->value('status')
                : DB::table('company_sites')->where('id', $row->company_id)->value('state');
            $terminal = $row->company_id ? ($state === 'suspended' || $row->entry_id)
                : in_array($state, ['needs_changes', 'rejected', 'completed', 'expired', 'archived', 'deleted'], true);
            if ($terminal) {
                $remaining = $row->state === 'running' && $row->ends_at
                    ? max(1, (int) $now->diffInSeconds(Carbon::parse($row->ends_at), false))
                    : ($row->remaining_seconds ?? $row->duration_hours * 3600);
                self::transition($row, 'review', ['remaining_seconds' => $remaining]);

                return;
            }
            if ($row->state === 'running') {
                self::transition($row, 'paused', [
                    'remaining_seconds' => max(1, (int) ceil($now->diffInSeconds(Carbon::parse($row->ends_at)))),
                    'starts_at' => null, 'ends_at' => null, 'paused_at' => $now,
                ]);
            } elseif ($row->state !== 'paused' || $row->next_check_at !== null) {
                DB::table('mon_promotions')->where('id', $row->id)->update(['next_check_at' => $now->copy()->addMinutes(10)]);
            }

            return;
        }
        if ($row->state === 'paused' && $row->paused_at && $row->next_check_at === null) {
            return;
        }
        if ($row->starts_at && $row->ends_at && $row->state === 'running') {
            DB::table('mon_promotions')->where('id', $row->id)->update([
                'next_check_at' => min(Carbon::parse($row->ends_at), $now->copy()->addMinutes(15)),
                'category_id' => $target->category_id, 'location_id' => $target->location_id,
            ]);
            self::emit($row, $target);

            return;
        }
        if ($row->state === 'scheduled' && $row->starts_at && Carbon::parse($row->starts_at)->gt($now)) {
            DB::table('mon_promotions')->where('id', $row->id)->update(['next_check_at' => $row->starts_at]);

            return;
        }
        $slots = self::surfaces($row->variant);
        $overlap = array_keys(array_filter(self::variants(), static fn (array $candidate): bool => array_intersect($candidate, $slots) !== []));
        $overlapping = DB::table('mon_promotions')->where($row->listing_id ? ['listing_id' => $row->listing_id] : ['company_id' => $row->company_id])
            ->whereIn('variant', $overlap);
        $prior = (clone $overlapping)->where('id', '<', $row->id)->whereIn('state', self::MUTABLE);
        $previous = (clone $prior)->orderByDesc('ends_at')->orderByDesc('id')->limit(20)->get(['ends_at']);
        if ($previous->contains(fn (stdClass $other): bool => $other->ends_at === null) || (clone $prior)->whereNull('ends_at')->exists()) {
            DB::table('mon_promotions')->where('id', $row->id)->update(['next_check_at' => $now->copy()->addMinutes(5)]);

            return;
        }
        $start = $now->copy();
        $runningUntil = (clone $overlapping)->where('state', 'running')->where('id', '<>', $row->id)->max('ends_at');
        foreach (array_filter([$row->requested_at, $previous->first()?->ends_at, $runningUntil]) as $at) {
            $start = max($start, Carbon::parse($at));
        }
        $end = $start->copy()->addSeconds($row->remaining_seconds ?? ($row->duration_hours * 3600));
        $state = $start->gt($now) ? 'scheduled' : 'running';
        $fields = ['starts_at' => $start, 'ends_at' => $end, 'paused_at' => null, 'remaining_seconds' => null,
            'category_id' => $target->category_id, 'location_id' => $target->location_id,
            'next_check_at' => $state === 'scheduled' ? $start : min($end, $now->copy()->addMinutes(15))];
        self::transition($row, $state, $fields);
        if ($state === 'running') {
            $row->starts_at = $start;
            self::emit($row, $target);
        }
    }

    private static function transition(stdClass $row, string $state, array $fields = [], ?int $actor = null, ?string $reason = null): void
    {
        $terminal = in_array($state, ['ended', 'review', 'cancelled', 'refunded'], true);
        $values = $fields + ['state' => $state, 'next_check_at' => $terminal ? null : now()->addMinutes(5)];
        DB::table('mon_promotions')->where('id', $row->id)->update($values);
        if ($terminal || $state === 'paused') {
            DB::table('mon_promotion_slots')->where('promotion_id', $row->id)->delete();
        }
        if ($row->state !== $state || $reason) {
            Monetization::audit('promotion.'.$state, $actor, $row->id, ['previous' => $row->state, 'reason' => $reason]);
        }
        if ($row->state !== $state && in_array($state, ['running', 'ended', 'review'], true)) {
            if ($row->authority_id === null) {
                return;
            }
            app(Notify::class)->record($row->authority_id, NotificationType::MonetizationPromotion, 'mon-promo:'.$row->id.':'.$state,
                null, self::LABELS[$row->variant].' · '.self::STATES[$state]);
        }
    }

    private static function emit(stdClass $row, Listing|stdClass $target): void
    {
        if ($row->variant === 'bump') {
            DB::table('listings')->where('id', $row->listing_id)
                ->where(fn ($q) => $q->whereNull('bumped_at')->orWhere('bumped_at', '<', $row->starts_at ?? now()))
                ->update(['bumped_at' => $row->starts_at ?? now()]);
        }
        $rotation = (int) hexdec(substr(hash('sha256', $row->public_id), 0, 8));
        $values = array_map(fn (string $surface): array => [
            'promotion_id' => $row->id, 'surface' => $surface, 'rotation' => $rotation,
            'category_id' => $target->category_id, 'location_id' => $target->location_id,
        ], self::surfaces($row->variant));
        DB::table('mon_promotion_slots')->upsert($values, ['promotion_id', 'surface'], ['category_id', 'location_id']);
    }

    public static function variants(): array
    {
        return ['bump' => ['bump']] + Catalogue::LISTING_PROMOTIONS + Catalogue::COMPANY_PROMOTIONS;
    }

    public static function surfaces(string $variant): array
    {
        return self::variants()[$variant] ?? [];
    }

    public static function target(stdClass $row): Listing|stdClass|null
    {
        if ($row->listing_id) {
            $listing = Listing::publicCatalog()->withoutEagerLoads()->where('status', 'published')->whereKey($row->listing_id)
                ->first(['id', 'public_id', 'slug', 'category_id', 'location_id', 'owner_id', 'guest_owner_id']);

            return $listing && GuestOwner::ownsListing($listing, $row->authority_id, $row->guest_owner_id ?? null) ? $listing : null;
        }

        if (! empty($row->entry_id) && ! DB::table('company_entries')->where(['id' => $row->entry_id, 'company_id' => $row->company_id, 'kind' => 'service'])
            ->whereNotNull('public_data')->whereNull('removed_at')->exists()) {
            return null;
        }

        return CompanyData::publicQuery()->where('c.owner_id', $row->authority_id)->where('c.id', $row->company_id)
            ->first(['c.id', 'c.public_id', 'c.slug', 'c.category_id', 'c.location_id', 'c.owner_id']);
    }

    public static function listingChanged(Listing $listing): void
    {
        $rows = DB::table('mon_promotions')->where('listing_id', $listing->id)->whereIn('state', self::MUTABLE)
            ->orderBy('id')->limit(16)->get();
        foreach ($rows as $row) {
            self::refresh($row);
        }
    }

    public static function tick(int $deadline): void
    {
        $due = DB::table('mon_promotions')->where('next_check_at', '<=', now())->orderBy('next_check_at')->orderBy('id')->limit(24)->get();
        foreach ($due as $row) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            self::underTargetLock($row, static fn () => self::refresh($row));
        }
    }

    public static function operate(int $id, string $action, int $actor, string $reason): void
    {
        $row = DB::table('mon_promotions')->where('id', $id)->firstOrFail();
        self::underTargetLock($row, static function () use ($id, $action, $actor, $reason): void {
            $row = DB::table('mon_promotions')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($row->state, self::MUTABLE, true) || $row->state === 'review', 409);
            if ($action === 'resume') {
                abort_unless(in_array($row->state, ['paused', 'review'], true) && self::target($row), 409);
                self::transition($row, 'pending_review', ['paused_at' => null, 'next_check_at' => now(), 'starts_at' => null, 'ends_at' => null], $actor, $reason);
                self::refresh($row);

                return;
            }
            if ($action === 'cancel') {
                // A paid, cancelled promotion requires the Stage 10 refund/review path.
                self::transition($row, $row->finance_item_id || $row->credit_use_id ? 'review' : 'cancelled', [], $actor, $reason);

                return;
            }
            abort_unless(in_array($row->state, ['running', 'scheduled', 'pending_review'], true), 409);
            $remaining = $row->ends_at ? max(0, (int) Carbon::now()->diffInSeconds(Carbon::parse($row->ends_at), false)) : $row->duration_hours * 3600;
            $remaining = min($remaining, $row->duration_hours * 3600);
            abort_unless($remaining > 0, 409);
            self::transition($row, 'paused', ['remaining_seconds' => $remaining, 'paused_at' => now(),
                'starts_at' => null, 'ends_at' => null, 'next_check_at' => null], $actor, $reason);
        });
    }

    private static function underTargetLock(stdClass $row, callable $work): void
    {
        DB::transaction(static function () use ($row, $work): void {
            DB::table($row->listing_id ? 'listings' : 'company_sites')->where('id', $row->listing_id ?? $row->company_id)
                ->lockForUpdate()->firstOrFail(['id']);
            $work();
        }, 3);
    }

    public static function requireEligible(?Listing $listing, ?stdClass $site, int $owner): void
    {
        if (! self::target((object) ['listing_id' => $listing?->id, 'company_id' => $site?->id, 'authority_id' => $owner])) {
            Finance::fail('Wybierz publiczną ofertę lub opublikowaną wizytówkę.');
        }
    }
}
