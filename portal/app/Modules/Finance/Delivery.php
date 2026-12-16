<?php

namespace App\Modules\Finance;

use App\Modules\Advertising\AdOrders;
use App\Modules\Cms\CmsSponsored;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PaidListingControl;
use App\Modules\Monetization\BenefitDelivery;
use App\Modules\Monetization\Referrals;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Delivery
{
    public function fulfil(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $query = DB::table('finance_orders')->where('id', $orderId);
            $order = (clone $query)->lockForUpdate()->firstOrFail();
            if ($order->delivery_status === 'done') {
                return;
            }
            if (! $order->paid_at || $order->status !== 'paid' || ($order->gross > 0 && ! $order->captured_payment_id)) {
                throw new ProviderFailure('delivery_without_capture', false);
            }
            $site = $order->company_id ? DB::table('company_sites')->where('id', $order->company_id)->lockForUpdate()->firstOrFail() : null;
            if ($site && ((int) $site->owner_id !== (int) $order->authority_id || $site->state === 'suspended')) {
                throw new ProviderFailure('company_unavailable');
            }
            foreach (DB::table('finance_items')->where('order_id', $orderId)->orderBy('id')->get() as $item) {
                $delivery = Finance::decode($item->delivery);
                $grant = match ($delivery['delivery_type']) {
                    'publication', 'renewal' => $this->publication($order, $item, $delivery),
                    'company' => $this->company($order, $item, $site, $delivery),
                    'ad_campaign' => AdOrders::fulfil($order, $item, $site, $delivery),
                    'sponsored_article' => CmsSponsored::fulfil($order, $item, $delivery),
                    'leads' => self::leads($order, $item, $site, $delivery),
                    default => app(BenefitDelivery::class)->grant($order, $item, $site, $delivery),
                };
                Finance::audit('order.entitlement_granted', $order->id, entity: $item->id, details: [
                    'grant' => $grant, 'module' => $delivery['delivery_type']]);
            }
            $query->update(['status' => 'fulfilled', 'delivery_status' => 'done', 'fulfilled_at' => now()]);
            if ($order->user_id !== null) {
                Referrals::qualify($order);
            }
            Finance::audit('order.fulfilled', $orderId);
        }, 3);
    }

    private function publication(stdClass $order, stdClass $item, array $data): int
    {
        $listing = Listing::query()->whereKey($data['listing_id'])->lockForUpdate()->first();
        if (! $listing || ! GuestOwner::ownsListing($listing, $order->user_id, $order->guest_owner_id) || (int) $listing->working()['category_id'] !== (int) $data['category_id']
            || $listing->working()['kind'] !== $data['listing_kind'] || $listing->status === 'deleted'
            || ($listing->status === 'archived' && PaidListingControl::state($listing->id) === null)) {
            throw new ProviderFailure('listing_changed');
        }

        return DB::table('listing_publication_grants')->insertGetId(['listing_id' => $listing->id, 'user_id' => $order->user_id, 'guest_owner_id' => $order->guest_owner_id,
            'category_id' => $data['category_id'], 'kind' => $data['listing_kind'], 'source_reference' => 'finance:'.$item->id,
            'amount_grosze' => $data['policy_fee'], 'purpose' => $data['delivery_type'], 'finance_item_id' => $item->id, 'expires_at' => now()->addDays($data['days'])]);
    }

    private function company(stdClass $order, stdClass $item, ?stdClass $site, array $data): int
    {
        if (! $site || ! in_array($data['tier'], ['premium', 'business', 'pro'], true)) {
            throw new ProviderFailure('company_plan_invalid', false);
        }
        $plans = DB::table('company_grants')->where('company_id', $site->id)
            ->whereNull('revoked_at')->where('ends_at', '>', now())->lockForUpdate()->get(['tier', 'ends_at']);
        $start = now();
        foreach ($plans as $plan) {
            if (Checkout::tierRank($plan->tier) >= Checkout::tierRank($data['tier']) && $plan->ends_at > $start->toDateTimeString()) {
                $start = Carbon::parse($plan->ends_at);
            }
        }

        return DB::table('company_grants')->insertGetId(['company_id' => $site->id, 'tier' => $data['tier'], 'actor_id' => $order->user_id,
            'reason' => 'Zamówienie '.$order->number, 'starts_at' => $start, 'ends_at' => $start->copy()->addDays($data['days'] * $item->quantity),
            'finance_item_id' => $item->id, 'origin' => 'purchase']);
    }

    public static function leads(stdClass $order, stdClass $item, ?stdClass $site, array $data, int $slot = 0, ?Carbon $start = null, ?Carbon $end = null): int
    {
        if (! $site || ! in_array($data['kind'], ['answer', 'contact'], true) || $data['units'] < 1 || $data['units'] > 500) {
            throw new ProviderFailure('lead_package_invalid', false);
        }
        $count = $data['units'] * $item->quantity;
        $grant = DB::table('lead_grants')->insertGetId(['grant_key' => (string) Str::uuid(), 'company_id' => $site->id,
            'authority_id' => $order->authority_id, 'actor_id' => $order->user_id, 'source' => 'purchase', 'kind' => $data['kind'],
            'total' => $count, 'available' => $count, 'finance_item_id' => $item->id,
            'component_slot' => $slot, 'starts_at' => $start ?? now(), 'expires_at' => $end ?? now()->addDays($data['days'])]);
        DB::table('lead_ledger')->insert(['company_id' => $site->id, 'grant_id' => $grant, 'actor_id' => $order->user_id,
            'entry_key' => 'finance:'.$item->id.($slot ? ':'.$slot : ''), 'kind' => 'grant', 'units' => $count, 'created_at' => now()]);

        return $grant;
    }
}
