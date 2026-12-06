<?php

namespace App\Modules\Advertising;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Finance;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Monetization\Credits;
use App\Modules\Monetization\Monetization;
use App\Modules\Monetization\Subscriptions;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final class AdOrders
{
    /** @param array<string,mixed> $data */
    public static function valid(array $data): bool
    {
        $mode = $data['sale_mode'] ?? null;
        $listing = $data['listing_promo_units'] ?? 0;
        $company = $data['company_promo_units'] ?? 0;

        return is_int($listing) && $listing >= 0 && $listing <= 10
            && is_int($company) && $company >= 0 && $company <= 10
            && in_array($data['pro_days'] ?? 0, [0, 30, 90, 180, 365], true)
            && in_array($mode, ['rotation', 'exclusive'], true)
            && match ($data['model'] ?? null) {
                'time' => true,
                'pack' => $mode === 'rotation' && in_array($data['pack_units'] ?? null, Ads::PACKS, true),
                'cpm' => $mode === 'rotation' && is_int($data['cpm_grosze'] ?? null) && $data['cpm_grosze'] >= 1
                    && $data['cpm_grosze'] <= 100000 && is_int($data['max_budget'] ?? null)
                    && $data['max_budget'] <= 10000000 && $data['max_budget'] >= 100,
                default => false,
            };
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function target(User $actor, string $publicId, array $data, bool $lock, bool $requireHold): array
    {
        Ads::requireSales();
        $row = Ads::campaign($actor, $publicId, 'billing_purchase', $lock);
        $advertiser = Ads::advertiser($actor, $row->advertiser_id, 'billing_purchase');
        $company = $advertiser->company_id ? DB::table('company_sites')->where('id', $advertiser->company_id)
            ->when($lock, fn ($query) => $query->sharedLock())->first() : null;
        if ($advertiser->company_id && (! $company || $company->state === 'suspended' || ! CompanyAccess::permitted($company, $actor, 'billing_purchase'))) {
            Ads::fail('Brak uprawnienia do złożenia zamówienia firmowego.');
        }
        if ((($data['company_promo_units'] ?? 0) || ($data['pro_days'] ?? 0)) && (! $company || $company->state !== 'published')) {
            Ads::fail('Pakiet z promocją firmy lub PRO wymaga opublikowanej wizytówki reklamodawcy.');
        }
        if ($advertiser->terms_version !== Ads::settings()->terms_version || ! in_array($row->state, ['submitted', 'approved'], true)
            || $row->ends_at <= now()->toDateTimeString()) {
            Ads::fail('Zgłoś kampanię z aktualnym terminem i zaakceptuj warunki reklamowe.');
        }
        $from = CarbonImmutable::parse($row->starts_at, 'UTC')->setTimezone('Europe/Warsaw');
        $until = CarbonImmutable::parse($row->ends_at, 'UTC')->setTimezone('Europe/Warsaw');
        $days = (int) $from->diffInDays($until);
        if ($row->model !== $data['model'] || $row->sale_mode !== $data['sale_mode'] || $days !== $data['days']
            || ($row->model === 'pack' && $row->units !== $data['pack_units'])) {
            Ads::fail('Wersja produktu nie odpowiada ustawieniom kampanii.');
        }
        $placements = DB::table('ad_campaign_slots')->where('campaign_id', $row->id)->orderBy('placement_id')->pluck('placement_id')->all();
        $targets = Finance::decode($row->targeting);
        $devices = Finance::decode($row->devices);
        $booking = AdBookings::occupied()->where('b.campaign_id', $row->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        if ($booking && ($booking->state !== 'held' || $booking->order_id !== null)) {
            Ads::fail('Przejdź do istniejącego zamówienia tej kampanii.');
        }
        if ($requireHold && ! $booking) {
            Ads::fail('Rezerwacja wygasła. Wróć do kampanii i ponownie wybierz zakup.');
        }

        return ['campaign_id' => $row->id, 'campaign_revision' => $row->revision, 'company_id' => $company?->id,
            'authority_id' => $company?->owner_id, 'placement_ids' => $placements,
            'ad_location_id' => count($targets['locations'] ?? []) === 1 ? $targets['locations'][0] : null,
            'category_id' => count($targets['categories'] ?? []) === 1 ? $targets['categories'][0] : null,
            'ad_device' => count($devices) === 1 ? array_values($devices)[0] : null, 'ad_days' => $days, 'booking_id' => $booking?->id,
            'starts_at' => $row->starts_at, 'ends_at' => $row->ends_at, 'targets' => $targets, 'devices' => $devices,
            'daily_units' => $row->daily_units, 'budget_grosze' => $row->budget_grosze];
    }

    /** @param array<string,mixed> $data */
    public static function prices(Builder $query, array $data): Builder
    {
        $placement = count($data['placement_ids']) === 1 ? $data['placement_ids'][0] : null;

        return $query->where(fn ($part) => $part->whereNull('p.ad_placement_id')->orWhere('p.ad_placement_id', $placement))
            ->where(fn ($part) => $part->whereNull('p.ad_location_id')->orWhere('p.ad_location_id', $data['ad_location_id']))
            ->where(fn ($part) => $part->whereNull('p.ad_device')->orWhere('p.ad_device', $data['ad_device']))
            ->where(fn ($part) => $part->whereNull('p.ad_days')->orWhere('p.ad_days', $data['ad_days']))
            ->orderByRaw('(p.ad_placement_id IS NOT NULL) + (p.ad_location_id IS NOT NULL) + (p.ad_device IS NOT NULL) + (p.ad_days IS NOT NULL) DESC');
    }

    /** @param array<string,mixed> $data */
    public static function gross(array $data, int $price): int
    {
        if ($data['model'] !== 'cpm') {
            return $price;
        }
        if ($data['budget_grosze'] < $price || $data['budget_grosze'] > $data['max_budget']) {
            Ads::fail('Budżet CPM musi mieścić się w granicach wybranego produktu.');
        }

        return (int) $data['budget_grosze'];
    }

    /** @param list<array<string,mixed>> $items */
    public static function attach(array $items, int $order, bool $paid): void
    {
        foreach ($items as $item) {
            $data = Finance::decode($item['delivery']);
            if ($data['delivery_type'] === 'ad_campaign') {
                AdBookings::attach($data['booking_id'], $order, $paid);
            }
        }
    }

    /** @param array<string,mixed> $delivery */
    public static function fulfil(stdClass $order, stdClass $item, ?stdClass $site, array $delivery): int
    {
        $booking = DB::table('ad_bookings')->where(['id' => $delivery['booking_id'], 'order_id' => $order->id,
            'campaign_id' => $delivery['campaign_id'], 'state' => 'confirmed'])->lockForUpdate()->first();
        if (! $booking) {
            throw new ProviderFailure('ad_booking_unconfirmed', false);
        }
        DB::table('ad_campaigns')->where('id', $booking->campaign_id)->update([
            'cpm_grosze' => $delivery['cpm_grosze'] ?? null,
        ]);
        if ((($delivery['company_promo_units'] ?? 0) || ($delivery['pro_days'] ?? 0)) && (! $site || $site->state !== 'published')) {
            throw new ProviderFailure('ad_bundle_company_unavailable', false);
        }
        $owner = (int) ($site->owner_id ?? $order->user_id);
        foreach (['listing_promo' => 'highlight', 'company_promo' => 'directory'] as $kind => $variant) {
            $units = $delivery[$kind.'_units'] ?? 0;
            if ($units > 0) {
                $grant = Credits::grant('finance:'.$item->id.':'.$kind, $item->id, $owner, $site?->id, null,
                    $kind, $units, 90, ['variant' => $variant, 'hours' => 168]);
                Monetization::audit('bundle.component', (int) $order->user_id, (int) $item->id, ['kind' => $kind, 'grant' => $grant]);
            }
        }
        if ($delivery['pro_days'] ?? 0) {
            $grant = Subscriptions::grant($site, $order, $item, ['tier' => 'pro', 'months' => 0, 'days' => $delivery['pro_days']], 'bundle');
            Monetization::audit('bundle.component', (int) $order->user_id, (int) $item->id, ['kind' => 'pro', 'grant' => $grant]);
        }

        return (int) $booking->id;
    }
}
