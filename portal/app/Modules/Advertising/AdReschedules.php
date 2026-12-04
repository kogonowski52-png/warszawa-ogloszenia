<?php

namespace App\Modules\Advertising;

use App\Modules\Finance\Finance;
use App\Modules\Finance\FinanceWork;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

final class AdReschedules
{
    public static function propose(int $bookingId, User $operator, string $start, string $reason): int
    {
        $booking = DB::table('ad_bookings')->where('id', $bookingId)->firstOrFail();
        $order = DB::table('finance_orders')->where('id', $booking->order_id)->lockForUpdate()->firstOrFail();
        self::reviewable($booking, $order);
        $oldStart = CarbonImmutable::parse($booking->starts_at, 'UTC')->setTimezone('Europe/Warsaw');
        $oldEnd = CarbonImmutable::parse($booking->ends_at, 'UTC')->setTimezone('Europe/Warsaw');
        [$from, $until] = Ads::interval($start, (int) $oldStart->diffInDays($oldEnd));
        if ($from < now()->toDateTimeString()) {
            Ads::fail('Wybierz przyszły termin, który reklamodawca będzie mógł zaakceptować.');
        }
        $proposal = DB::table('ad_reschedules')->insertGetId(['booking_id' => $booking->id, 'operator_id' => $operator->id,
            'starts_at' => $from, 'ends_at' => $until, 'proposed_at' => now()]);
        Ads::audit('booking.term_proposed', $booking->campaign_id, $operator->id,
            ['proposal' => $proposal, 'from' => $from, 'until' => $until, 'reason' => $reason]);

        return $booking->campaign_id;
    }

    public static function accept(stdClass $campaign, User $actor, int $proposalId): void
    {
        $proposal = DB::table('ad_reschedules')->where('id', $proposalId)->firstOrFail();
        $linked = DB::table('ad_bookings')->where(['id' => $proposal->booking_id, 'campaign_id' => $campaign->id])->firstOrFail();
        $orderQuery = DB::table('finance_orders')->where('id', $linked->order_id);
        $order = (clone $orderQuery)->lockForUpdate()->firstOrFail();
        $bookingQuery = DB::table('ad_bookings')->where('id', $linked->id);
        $booking = (clone $bookingQuery)->lockForUpdate()->firstOrFail();
        self::reviewable($booking, $order);
        $query = DB::table('ad_campaigns')->where('id', $campaign->id);
        $row = (clone $query)->lockForUpdate()->firstOrFail();
        $last = DB::table('ad_reschedules')->where('booking_id', $booking->id)->orderByDesc('id')->lockForUpdate()->firstOrFail();
        if ((int) $last->id !== $proposalId || $last->accepted_at || $last->starts_at < now()->toDateTimeString()
            || ! in_array($row->state, ['submitted', 'approved', 'paused'], true)
            || AdBookings::occupied()->where('b.campaign_id', $row->id)->exists()) {
            Ads::fail('Propozycja jest nieaktualna lub kampania ma już inną rezerwację.');
        }
        $slots = DB::table('ad_booking_slots')->where('booking_id', $booking->id)->pluck('placement_id');
        $placements = DB::table('ad_placements')->whereIn('id', $slots)->orderBy('id')->lockForUpdate()->get();
        foreach ($placements as $placement) {
            if (! AdBookings::capacity($placement, $last->starts_at, $last->ends_at, $booking->sale_mode, lock: true)) {
                Ads::fail('Proponowany termin został zajęty. Poproś obsługę o nową propozycję.');
            }
        }
        $term = ['starts_at' => $last->starts_at, 'ends_at' => $last->ends_at];
        $bookingQuery->update($term + ['state' => 'confirmed']);
        $query->update($term + ['revision' => $row->revision + 1, 'updated_at' => now()]);
        DB::table('ad_reschedules')->where('id', $last->id)->update(['accepted_by' => $actor->id, 'accepted_at' => now()]);
        $orderQuery->update(['status' => 'paid', 'delivery_status' => 'queued']);
        DB::table('finance_issues')->where(['order_id' => $order->id, 'state' => 'open'])
            ->whereIn('kind', ['ad_booking_late', 'payment_late'])->update(['state' => 'resolved', 'resolved_by' => $last->operator_id, 'resolved_at' => now()]);
        FinanceWork::queue('fulfil', $order->id, true);
        Finance::audit('order.ad_rescheduled', $order->id, $actor->id, details: $term + ['proposal' => $last->id]);
        Ads::audit('booking.term_accepted', $row->id, $actor->id, $term + ['proposal' => $last->id, 'order' => $order->id]);
    }

    private static function reviewable(stdClass $booking, stdClass $order): void
    {
        if ($booking->state !== 'review' || $order->status !== 'review' || ! $order->paid_at || ! $order->captured_payment_id
            || $order->refunded || $order->reserved_refund || ! DB::table('finance_issues')->where(['order_id' => $order->id,
                'issue_key' => 'ad_booking_late:'.$booking->id, 'state' => 'open'])->exists()) {
            Ads::fail('Nowy termin dotyczy opłaconej kampanii ze sprawą spóźnionej płatności.');
        }
    }
}
