<?php

namespace App\Modules\Cms;

use App\Modules\Advertising\AdBookings;
use App\Modules\Advertising\AdOrders;
use App\Modules\Advertising\Ads;
use App\Modules\Finance\Finance;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CmsSponsored
{
    public static function valid(array $data, int $days): bool
    {
        return $days >= 1 && $days <= 365 && is_int($data['photos'] ?? null) && $data['photos'] >= 1 && $data['photos'] <= 16
            && is_int($data['featured_days'] ?? null) && $data['featured_days'] >= 0 && $data['featured_days'] <= $days
            && is_int($data['places'] ?? null) && $data['places'] >= 1 && $data['places'] <= 20
            && is_bool($data['banner'] ?? null) && is_string($data['terms'] ?? null) && strlen($data['terms']) <= 40;
    }

    public static function brief(string $identifier, User $actor, string $ability = 'ads_read', bool $lock = false): stdClass
    {
        $row = DB::table('ad_sponsored_briefs')->where('public_id', $identifier)->whereNotNull('created_by')
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        Ads::advertiser($actor, $row->advertiser_id, $ability);

        return $row;
    }

    public static function target(User $actor, string $identifier, int $product, array $delivery, bool $lock, bool $requireHold): array
    {
        Ads::requireSales();
        $row = self::brief($identifier, $actor, 'billing_purchase', $lock);
        $advertiser = Ads::advertiser($actor, $row->advertiser_id, 'billing_purchase');
        $company = $advertiser->company_id ? DB::table('company_sites')->where('id', $advertiser->company_id)
            ->where('state', 'published')->when($lock, fn ($query) => $query->sharedLock())->first() : null;
        if (! $company || (int) $row->product_id !== $product || ! in_array($row->state, ['review', 'approved'], true)
            || $advertiser->terms_version !== Ads::settings()->terms_version || $row->order_id !== null) {
            Finance::fail('Wybierz zgłoszony materiał firmy, który oczekuje na zamówienie.');
        }
        $booking = [];
        if ($delivery['banner']) {
            $campaign = DB::table('ad_campaigns')->where(['id' => $row->campaign_id, 'advertiser_id' => $advertiser->id, 'model' => 'time'])->first();
            if (! $campaign) {
                Finance::fail('W pakiecie z banerem wybierz kampanię czasową tej firmy.');
            }
            $booking = AdOrders::target($actor, $campaign->public_id, [
                'model' => 'time', 'sale_mode' => $campaign->sale_mode, 'days' => $delivery['days'],
            ], $lock, $requireHold);
        }

        return ['brief_id' => (int) $row->id, 'company_id' => (int) $company->id, 'authority_id' => (int) $company->owner_id, 'category_id' => $company->category_id] + $booking;
    }

    public static function attach(array $items, int $order): void
    {
        foreach ($items as $item) {
            $delivery = Finance::decode($item['delivery']);
            if ($delivery['delivery_type'] !== 'sponsored_article') {
                continue;
            }
            $updated = DB::table('ad_sponsored_briefs')->where('id', $delivery['brief_id'])->whereNull('order_id')
                ->update(['order_id' => $order, 'updated_at' => now()]);
            abort_unless($updated === 1, 409);
            if (! empty($delivery['booking_id'])) {
                AdBookings::attach($delivery['booking_id'], $order, false);
            }
        }
    }

    public static function fulfil(stdClass $order, stdClass $item, array $delivery): int
    {
        $query = DB::table('ad_sponsored_briefs')->where(['id' => $delivery['brief_id'], 'order_id' => $order->id, 'product_id' => $item->product_id]);
        $brief = (clone $query)->lockForUpdate()->first();
        if (! $brief || ! $order->captured_payment_id || ! in_array($order->mode, ['AUTOMATED_TEST', 'SANDBOX'], true)
            || ($brief->granted_item_id !== null && (int) $brief->granted_item_id !== (int) $item->id)) {
            throw new ProviderFailure('cms_sponsor_payment_scope', false);
        }
        if ($delivery['banner'] && ! DB::table('ad_bookings')->where(['id' => $delivery['booking_id'], 'order_id' => $order->id, 'state' => 'confirmed'])->exists()) {
            throw new ProviderFailure('cms_sponsor_booking_unconfirmed', false);
        }
        $query->update(['granted_item_id' => $item->id, 'updated_at' => now()]);
        Ads::audit('sponsored.paid', $brief->campaign_id, $order->user_id, ['brief' => $brief->public_id]);

        return (int) $brief->id;
    }

    public static function settled(Builder $query): Builder
    {
        return $query->from('ad_sponsored_briefs as b')->join('finance_orders as o', 'o.id', '=', 'b.order_id')
            ->join('finance_items as i', 'i.id', '=', 'b.granted_item_id')->whereColumn('i.order_id', 'o.id')
            ->where('b.state', 'approved')->whereNotNull('o.captured_payment_id')->whereNotNull('o.paid_at')
            ->whereIn('o.status', ['fulfilled', 'partially_refunded'])->whereIn('o.mode', ['AUTOMATED_TEST', 'SANDBOX']);
    }

    public static function assertPaid(stdClass $entry): array
    {
        $line = self::settled(DB::query())->where('b.entry_id', $entry->id)->first(['b.id', 'b.product_id', 'i.delivery']);
        if (! $line) {
            throw ValidationException::withMessages(['payment' => 'Artykuł sponsorowany wymaga zaakceptowanego briefu i rozliczonego zamówienia testowego.']);
        }
        $delivery = Finance::decode($line->delivery);
        DB::table('finance_products')->where('id', $line->product_id)->lockForUpdate()->firstOrFail();
        $start = CarbonImmutable::now('Europe/Warsaw')->startOfDay();
        $slots = DB::table('cms_publications as p')->join('ad_sponsored_briefs as b', 'b.entry_id', '=', 'p.entry_id')
            ->where('b.product_id', $line->product_id)->where('p.entry_id', '<>', $entry->id)
            ->where('p.first_published_at', '>=', $start->utc())->where('p.first_published_at', '<', $start->addDay()->utc())
            ->limit((int) $delivery['places'])->sharedLock()->select('p.entry_id');
        if ($entry->published_at === null && DB::query()->fromSub($slots, 'occupied')->count() >= (int) $delivery['places']) {
            throw ValidationException::withMessages(['at' => 'Wyczerpano dzisiejszą liczbę publikacji w tym pakiecie.']);
        }

        return $delivery;
    }

    public static function label(int $entry): ?string
    {
        return DB::table('ad_sponsored_briefs as b')->join('ad_advertisers as a', 'a.id', '=', 'b.advertiser_id')
            ->where('b.entry_id', $entry)->value('a.public_name');
    }
}
