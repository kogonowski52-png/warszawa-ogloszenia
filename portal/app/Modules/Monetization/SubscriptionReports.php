<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Reports;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SubscriptionReports
{
    public static function forMonth(string $mode, string $month): array
    {
        $day = Carbon::parse($month.'-01', 'Europe/Warsaw');
        $from = $day->copy()->utc()->toDateTimeString();
        $until = $day->addMonth()->utc()->toDateTimeString();
        $now = now();
        $asOf = min($until, $now->toDateTimeString());
        $grants = DB::table('company_grants as g')->join('finance_items as i', 'i.id', '=', 'g.finance_item_id')
            ->join('finance_orders as o', 'o.id', '=', 'i.order_id')->where('o.mode', $mode)->whereIn('g.origin', ['subscription', 'bundle'])
            ->whereNull('g.revoked_at')->whereNotNull('o.paid_at')->where('o.refunded', 0);
        $current = (clone $grants)->where('g.starts_at', '<=', $asOf)->where('g.ends_at', '>', $asOf)
            ->selectRaw("g.tier, COUNT(DISTINCT g.company_id) AS companies,
                SUM(CASE WHEN g.origin='subscription' THEN i.gross / COALESCE(g.term_months, g.term_days / 30, 1) ELSE 0 END) AS mrr")
            ->groupBy('g.tier')->get();
        $opened = (clone $grants)->where('g.starts_at', '<', $from)->where('g.ends_at', '>=', $from)->distinct()->count('g.company_id');
        $new = (clone $grants)->where('g.starts_at', '>=', $from)->where('g.starts_at', '<', $asOf)->distinct()->count('g.company_id');
        $renewed = (clone $grants)->where('g.starts_at', '>=', $from)->where('g.starts_at', '<', $asOf)
            ->whereExists(fn ($q) => $q->from('company_grants as old')->selectRaw('1')->whereColumn('old.company_id', 'g.company_id')
                ->whereNotNull('old.finance_item_id')->whereColumn('old.ends_at', 'g.starts_at'))->distinct()->count('g.company_id');
        $lost = (clone $grants)->where('g.starts_at', '<', $from)->where('g.ends_at', '>=', $from)
            ->where('g.ends_at', '<', $asOf)->whereNotExists(fn ($q) => $q->from('company_grants as next')->selectRaw('1')
            ->whereColumn('next.company_id', 'g.company_id')->whereIn('next.origin', ['subscription', 'bundle'])
            ->whereNull('next.revoked_at')->where('next.starts_at', '<=', $asOf)->where('next.ends_at', '>', $asOf))
            ->distinct()->count('g.company_id');
        $prefs = DB::table('mon_subscription_preferences')->where('cancelled_at', '>=', $from)->where('cancelled_at', '<', $asOf)->count();
        $trials = DB::table('mon_trials')->where('granted_at', '>=', $from)->where('granted_at', '<', $asOf)->count();
        $converted = DB::table('mon_trials as t')->where('t.granted_at', '>=', $from)->where('t.granted_at', '<', $asOf)
            ->whereExists(fn ($q) => $q->from('company_grants as g')->join('finance_items as i', 'i.id', '=', 'g.finance_item_id')
                ->join('finance_orders as o', 'o.id', '=', 'i.order_id')->selectRaw('1')->whereColumn('g.company_id', 't.company_id')
                ->where('o.mode', $mode)->whereNotNull('o.paid_at')->where('o.refunded', 0)->whereColumn('o.paid_at', '>=', 't.granted_at')
                ->where('o.paid_at', '<', $asOf))->count();
        $pending = DB::table('finance_orders as o')->where('o.mode', $mode)->whereIn('o.status', ['pending', 'verifying'])
            ->where('o.expires_at', '>', $now)->whereExists(fn ($q) => $q->from('finance_items as i')->selectRaw('1')->whereColumn('i.order_id', 'o.id')
            ->where('i.delivery->delivery_type', 'subscription'))->count();
        $failed = DB::table('finance_orders as o')->where('o.mode', $mode)->whereNull('o.paid_at')
            ->where('o.created_at', '>=', $from)->where('o.created_at', '<', $asOf)->whereIn('o.status', ['expired', 'cancelled', 'review'])
            ->whereExists(fn ($q) => $q->from('finance_items as i')->selectRaw('1')->whereColumn('i.order_id', 'o.id')
                ->where('i.delivery->delivery_type', 'subscription'))->count();
        $finance = app(Reports::class)->summary($mode, $from, $until);
        $products = DB::table('mon_finance_products as d')->join('finance_products as p', 'p.sku', '=', 'd.sku')
            ->where('d.mode', $mode)->where('d.day', '>=', Reports::localDate($from))->where('d.day', '<', Reports::localDate($until))
            ->whereIn('p.kind', ['subscription', 'bundle', 'listing_promo', 'company_promo', 'listing_package'])
            ->groupBy('p.kind')->selectRaw('p.kind,SUM(d.quantity) AS quantity,SUM(d.gross) AS gross')->get()->keyBy('kind');
        $mrr = (int) round($current->sum('mrr'));

        return compact('current', 'opened', 'lost', 'new', 'renewed', 'prefs', 'trials', 'converted', 'pending', 'failed', 'mrr', 'finance', 'products')
            + ['arr' => $mrr * 12, 'churn' => $opened ? round($lost / $opened * 100, 2) : null, 'asOf' => $asOf];
    }
}
