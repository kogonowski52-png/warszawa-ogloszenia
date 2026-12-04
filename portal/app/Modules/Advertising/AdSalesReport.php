<?php

namespace App\Modules\Advertising;

use App\Modules\Finance\Finance;
use App\Modules\Monetization\FinancialRollups;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AdSalesReport
{
    public function __invoke(Request $request): View
    {
        $range = AdReports::range($request);
        $input = $request->validate(['mode' => ['nullable', Rule::in(FinancialRollups::MODES)]]);
        $mode = $input['mode'] ?? (Finance::mode() === 'DISABLED' ? 'LIVE' : Finance::mode());
        $from = CarbonImmutable::parse($range['from'], 'Europe/Warsaw')->utc();
        $until = CarbonImmutable::parse($range['until'], 'Europe/Warsaw')->addDay()->utc();
        $sales = DB::table('finance_orders as o')->join('ad_bookings as b', 'b.order_id', '=', 'o.id')
            ->join('ad_campaigns as c', 'c.id', '=', 'b.campaign_id')->where('o.mode', $mode)
            ->where('o.paid_at', '>=', $from)->where('o.paid_at', '<', $until);
        $totals = (clone $sales)->selectRaw('COUNT(*) AS orders, COALESCE(SUM(o.gross),0) AS gross, COALESCE(SUM(o.net),0) AS net,
            COALESCE(SUM(o.tax),0) AS tax, COALESCE(SUM(o.refunded),0) AS refunds, COALESCE(SUM(o.gross-o.refunded),0) AS balance')->firstOrFail();
        $byAdvertiser = (clone $sales)->join('ad_advertisers as a', 'a.id', '=', 'c.advertiser_id')
            ->groupBy('a.id', 'a.public_name')->selectRaw('a.public_name AS label, SUM(o.gross) AS gross, COUNT(*) AS quantity')
            ->orderByDesc('gross')->limit(30)->get();
        $byCategory = (clone $sales)->join('finance_items as i', 'i.order_id', '=', 'o.id')
            ->leftJoin('categories as cat', 'cat.id', '=', DB::raw("CASE WHEN JSON_TYPE(JSON_EXTRACT(i.delivery,'$.category_id')) = 'INTEGER' THEN CAST(JSON_UNQUOTE(JSON_EXTRACT(i.delivery,'$.category_id')) AS UNSIGNED) END"))
            ->groupBy('cat.id', 'cat.name')->selectRaw("COALESCE(cat.name,'Ogólna lub wiele kategorii') AS label, SUM(i.gross) AS gross, COUNT(*) AS quantity")
            ->orderByDesc('gross')->limit(30)->get();
        $bookingGroups = DB::table('ad_booking_slots')->whereIn('booking_id', (clone $sales)->select('b.id'))->selectRaw('booking_id, COUNT(*) AS slots, MIN(placement_id) AS placement_id')->groupBy('booking_id');
        $byPlacement = (clone $sales)->joinSub($bookingGroups, 'ps', 'ps.booking_id', '=', 'b.id')
            ->leftJoin('ad_placements as p', fn ($join) => $join->on('p.id', '=', 'ps.placement_id')->where('ps.slots', 1))
            ->groupBy('p.id', 'p.label')->selectRaw("COALESCE(p.label,'Kampanie wielomiejscowe') AS label, SUM(o.gross) AS gross, COUNT(*) AS quantity")
            ->orderByDesc('gross')->limit(30)->get();
        $upcoming = AdBookings::occupied()->join('ad_campaigns as c', 'c.id', '=', 'b.campaign_id')
            ->join('finance_orders as o', 'o.id', '=', 'b.order_id')->where('o.mode', $mode)->where('b.ends_at', '>', now())
            ->orderBy('b.ends_at')->limit(15)->get(['c.name', 'b.state', 'b.starts_at', 'b.ends_at']);

        return view('ads.sales', compact('range', 'mode', 'totals', 'byAdvertiser', 'byCategory', 'byPlacement', 'upcoming'));
    }
}
