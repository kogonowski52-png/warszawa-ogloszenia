<?php

namespace App\Modules\Advertising;

use App\Modules\Finance\Finance;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final class AdBookings
{
    public static function occupied(): Builder
    {
        return DB::table('ad_bookings as b')->where(function ($query): void {
            $query->where('b.state', 'confirmed')->orWhere(fn ($held) => $held->where('b.state', 'held')->where('b.hold_until', '>', now()));
        });
    }

    public static function capacity(stdClass $placement, string $from, string $until, string $mode, ?int $except = null, bool $lock = false): bool
    {
        if (! $placement->enabled || ! $placement->bookable || DB::table('ad_blackouts')
            ->where('placement_id', $placement->id)->where('starts_at', '<', $until)->where('ends_at', '>', $from)
            ->when($lock, fn ($query) => $query->sharedLock())->first()) {
            return false;
        }
        $intervals = self::occupied()->join('ad_booking_slots as s', 's.booking_id', '=', 'b.id')
            ->where('s.placement_id', $placement->id)
            ->where('b.starts_at', '<', $until)->where('b.ends_at', '>', $from)
            ->when($except, fn ($query) => $query->where('b.id', '<>', $except))
            ->when($lock, fn ($query) => $query->lock('FOR SHARE OF b, s'))->get(['b.starts_at', 'b.ends_at', 'b.sale_mode']);

        return self::fits($placement, $from, $until, $mode, $intervals);
    }

    /** @param iterable<stdClass> $intervals */
    public static function fits(stdClass $placement, string $from, string $until, string $mode, iterable $intervals): bool
    {
        $changes = [$from => 0];
        foreach ($intervals as $interval) {
            $start = max($from, $interval->starts_at);
            $end = min($until, $interval->ends_at);
            if ($start >= $end) {
                continue;
            }
            $load = $interval->sale_mode === 'exclusive' ? $placement->capacity : 1;
            $changes[$start] = ($changes[$start] ?? 0) + $load;
            $changes[$end] = ($changes[$end] ?? 0) - $load;
        }
        ksort($changes);
        $load = $mode === 'exclusive' ? $placement->capacity : 1;
        foreach ($changes as $delta) {
            $load += $delta;
            if ($load > $placement->capacity) {
                return false;
            }
        }

        return true;
    }

    public static function hold(int $campaignId, int $actor): stdClass
    {
        return DB::transaction(function () use ($campaignId, $actor): stdClass {
            $campaign = DB::table('ad_campaigns')->where('id', $campaignId)->lockForUpdate()->firstOrFail();
            if (! in_array($campaign->state, ['submitted', 'approved'], true) || $campaign->ends_at <= now()->toDateTimeString()) {
                Ads::fail('Kampania musi być zgłoszona do moderacji i mieć aktualny termin.');
            }
            $placementIds = DB::table('ad_campaign_slots')->where('campaign_id', $campaignId)->orderBy('placement_id')->pluck('placement_id');
            $placements = DB::table('ad_placements')->whereIn('id', $placementIds)->orderBy('id')->lockForUpdate()->get();
            if ($placements->isEmpty()) {
                Ads::fail('Wybierz co najmniej jedną powierzchnię.');
            }
            $existing = self::occupied()->where('b.campaign_id', $campaignId)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->state === 'held' && $existing->order_id === null) {
                    return $existing;
                }
                Ads::fail('Ta kampania ma już zamówienie lub potwierdzoną rezerwację.');
            }
            foreach ($placements as $placement) {
                if (! self::capacity($placement, $campaign->starts_at, $campaign->ends_at, $campaign->sale_mode, lock: true)) {
                    Ads::fail('Termin przestał być dostępny. Wybierz inny termin w kalendarzu.');
                }
            }
            $holdUntil = now()->addMinutes((int) Ads::settings()->hold_minutes);
            $id = DB::table('ad_bookings')->insertGetId(['campaign_id' => $campaignId, 'state' => 'held',
                'sale_mode' => $campaign->sale_mode, 'starts_at' => $campaign->starts_at, 'ends_at' => $campaign->ends_at, 'hold_until' => $holdUntil, 'created_at' => now()]);
            DB::table('ad_booking_slots')->insert($placements->map(fn (stdClass $row): array => ['booking_id' => $id, 'placement_id' => $row->id])->all());
            Ads::audit('booking.held', $campaignId, $actor, ['booking' => $id, 'until' => $holdUntil->toIso8601String()]);

            return DB::table('ad_bookings')->where('id', $id)->firstOrFail();
        }, 3);
    }

    public static function attach(int $booking, int $order, bool $paid): void
    {
        $query = DB::table('ad_bookings')->where('id', $booking);
        $row = (clone $query)->lockForUpdate()->firstOrFail();
        if ($row->state !== 'held' || $row->order_id !== null || $row->hold_until <= now()->toDateTimeString()) {
            Ads::fail('Rezerwacja wygasła. Wróć do kampanii i sprawdź dostępność terminu.');
        }
        $query->update(['order_id' => $order, 'state' => $paid ? 'confirmed' : 'held']);
        DB::table('finance_orders')->where('id', $order)->where('expires_at', '>', $row->hold_until)->update(['expires_at' => $row->hold_until]);
        Ads::audit($paid ? 'booking.confirmed' : 'booking.ordered', $row->campaign_id, null, ['order' => $order, 'booking' => $booking]);
    }

    public static function capture(int $order, bool $late): bool
    {
        $query = DB::table('ad_bookings')->where('order_id', $order);
        $row = (clone $query)->lockForUpdate()->first();
        if (! $row) {
            return $late;
        }
        $late = $late || $row->state !== 'held' || $row->hold_until <= now()->toDateTimeString();
        $query->update(['state' => $late ? 'review' : 'confirmed']);
        Ads::audit($late ? 'booking.review' : 'booking.confirmed', $row->campaign_id, null, ['order' => $order, 'booking' => $row->id]);
        if ($late) {
            Finance::issue('ad_booking_late:'.$row->id, 'ad_booking_late', $order);
        }

        return $late;
    }

    public static function releaseOrder(int $order, string $state, bool $partial = false): void
    {
        $query = DB::table('ad_bookings')->where('order_id', $order);
        $row = (clone $query)->lockForUpdate()->first();
        if (! $row || ($state !== 'refunded' && $row->state !== 'held') || $row->state === $state) {
            return;
        }
        if ($partial) {
            Finance::issue('ad_booking_partial:'.$row->id, 'ad_booking_partial', $order);
        }
        $query->update(['state' => $partial ? 'review' : $state]);
        Ads::audit($partial ? 'booking.partial_review' : 'booking.'.$state, $row->campaign_id, null, ['order' => $order]);
    }

    public static function releaseCart(int $campaign, int $actor): void
    {
        DB::transaction(function () use ($campaign, $actor): void {
            $changed = DB::table('ad_bookings')->where('campaign_id', $campaign)->whereNull('order_id')->where('state', 'held')
                ->update(['state' => 'cancelled']);
            if ($changed) {
                Ads::audit('booking.cart_removed', $campaign, $actor);
            }
        }, 3);
    }

    public static function expire(): void
    {
        $rows = DB::table('ad_bookings')->where('state', 'held')->where('hold_until', '<=', now())->orderBy('hold_until')->limit(30)->get(['id', 'campaign_id']);
        foreach ($rows as $row) {
            DB::transaction(function () use ($row): void {
                if (DB::table('ad_bookings')->where(['id' => $row->id, 'state' => 'held'])->where('hold_until', '<=', now())->update(['state' => 'expired'])) {
                    Ads::audit('booking.expired', $row->campaign_id, null, ['booking' => $row->id]);
                }
            }, 3);
        }
    }
}
