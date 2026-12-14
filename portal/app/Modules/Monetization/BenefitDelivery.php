<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Delivery;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Listings\Listing;
use stdClass;

final class BenefitDelivery
{
    /** Called with the order and, for company purchases, the company row locked. */
    public function grant(stdClass $order, stdClass $item, ?stdClass $site, array $data): int
    {
        $key = 'finance:'.$item->id;
        $owner = (int) ($site->owner_id ?? $order->user_id);
        $kind = $data['delivery_type'];
        Catalogue::validate($kind, $data, (int) $data['days']);
        if ($kind === 'listing_package') {
            return Credits::grant($key, $item->id, $owner, $site?->id, $data['scope'] === 'category' ? $data['category_id'] : null,
                'publication', $data['units'] * $item->quantity, $data['days'], Catalogue::options($kind, $data));
        }
        if ($kind === 'photo_package') {
            return Credits::grant($key, $item->id, $owner, null, null, 'photos', $item->quantity, $data['days'], ['extra' => $data['extra']]);
        }
        if ($kind === 'subscription') {
            return Subscriptions::grant($site, $order, $item, $data);
        }
        if (in_array($kind, ['listing_promo', 'company_promo'], true)) {
            $listing = isset($data['listing_id']) ? Listing::query()->lockForUpdate()->find($data['listing_id']) : null;
            if (($kind === 'listing_promo' && (! $listing || ! GuestOwner::ownsListing($listing, $order->user_id, $order->guest_owner_id ?? null)))
                || ($kind === 'company_promo' && ! $site)) {
                throw new ProviderFailure('promotion_authority_changed', false);
            }

            $buyer = isset($order->guest_owner_id) ? GuestOwner::query()->findOrFail($order->guest_owner_id) : $owner;

            return Promotions::create($key, $buyer, $listing, $site, $data['variant'], $data['days'] * 24,
                $data['requested_at'], (int) $item->id, entry: $data['entry_id'] ?? null);
        }
        if ($kind !== 'bundle') {
            throw new ProviderFailure('delivery_undefined', false);
        }
        $first = null;
        foreach ($data['components'] as $index => $component) {
            $slot = $index + 1;
            $id = match ($component['kind']) {
                'subscription' => Subscriptions::grant($site, $order, $item, $component, 'bundle'),
                'leads' => Delivery::leads($order, $item, $site, ['kind' => $component['credit_kind']] + $component, $slot),
                default => Credits::grant($key.':'.$slot, $item->id, $owner, $site?->id, null, $component['kind'],
                    $component['units'], $component['days'], $component),
            };
            $first ??= $id;
            Monetization::audit('bundle.component', (int) $order->user_id, (int) $item->id,
                ['slot' => $slot, 'kind' => $component['kind'], 'grant' => $id]);
        }

        return $first;
    }
}
