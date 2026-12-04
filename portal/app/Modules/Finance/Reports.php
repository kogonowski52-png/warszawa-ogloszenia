<?php

namespace App\Modules\Finance;

use App\Modules\Monetization\FinancialRollups;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class Reports
{
    /** @param list<string> $columns */
    public static function csv(string $name, Builder $query, array $columns): StreamedResponse
    {
        return response()->streamDownload(static function () use ($query, $columns): void {
            $file = fopen('php://output', 'wb');
            if ($file === false) {
                return;
            }
            fputcsv($file, $columns, ';', '"', '');
            foreach ($query->select(array_unique([...$columns, 'id']))->reorder()->lazyById(350) as $record) {
                $values = array_map(static function (string $field) use ($record): mixed {
                    $value = $record->{$field};

                    return is_string($value) && preg_match('/\A[\s\x00-\x1f]*[=+@-]/', $value) ? "'".$value : $value;
                }, $columns);
                fputcsv($file, $values, ';', '"', '');
            }
            fclose($file);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public static function localDate(string $utc): string
    {
        return Carbon::parse($utc, 'UTC')->setTimezone('Europe/Warsaw')->toDateString();
    }

    /** @return array<string,mixed> */
    public function summary(string $mode, string $from, string $until): array
    {
        return FinancialRollups::read($mode, $from, $until) ?? $this->sourceSummary($mode, $from, $until);
    }

    public function sourceSummary(string $mode, string $from, string $until): array
    {
        $raw = $this->source($mode, $from, $until);

        return self::present($raw['totals'], $raw['items'], null, 'source');
    }

    public function source(string $mode, string $from, string $until): array
    {
        $orders = DB::table('finance_orders')->where('mode', $mode)->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw("COUNT(*) AS total, SUM(paid_at IS NULL AND status IN ('cancelled', 'expired', 'review')) AS failed")->firstOrFail();
        $paid = DB::table('finance_orders')->where('mode', $mode)->where('paid_at', '>=', $from)->where('paid_at', '<', $until);
        $sales = $paid->selectRaw('COUNT(*) AS paid, SUM(gross) AS gross, SUM(net) AS net, SUM(tax) AS tax, SUM(gross > 0) AS payment_count')->firstOrFail();
        $refunds = DB::table('finance_refunds as r')->join('finance_payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.mode', $mode)->where('r.confirmed_at', '>=', $from)->where('r.confirmed_at', '<', $until)
            ->selectRaw('COUNT(*) AS entries, SUM(r.gross) AS gross')->firstOrFail();
        $settlements = DB::table('finance_settlements')->where('mode', $mode)->where('settled_on', '>=', self::localDate($from))
            ->where('settled_on', '<', self::localDate($until))->selectRaw('COUNT(*) AS entries, SUM(fee) AS fees, SUM(net) AS net')->firstOrFail();
        $byProductRate = DB::table('finance_orders as o')->join('finance_items as i', 'i.order_id', '=', 'o.id')
            ->where('o.mode', $mode)->where('o.paid_at', '>=', $from)->where('o.paid_at', '<', $until)
            ->groupBy('i.sku', 'i.tax_code', 'i.tax_basis_points')
            ->selectRaw('i.sku, i.tax_code, i.tax_basis_points, SUM(i.quantity) AS quantity, SUM(i.gross) AS gross, SUM(i.net) AS net, SUM(i.tax) AS tax')
            ->get();

        return ['totals' => [
            'orders' => (int) $orders->total, 'failed' => (int) $orders->failed, 'paid' => (int) $sales->paid,
            'gross' => (int) $sales->gross, 'net' => (int) $sales->net, 'tax' => (int) $sales->tax,
            'payments' => (int) $sales->payment_count, 'refunds' => (int) $refunds->gross, 'refund_count' => (int) $refunds->entries,
            'settled_count' => (int) $settlements->entries, 'settled_fees' => (int) $settlements->fees, 'settled_net' => (int) $settlements->net,
        ], 'items' => $byProductRate];
    }

    public static function present(array $totals, Collection $byProductRate, ?string $updated, string $basis): array
    {
        $products = $byProductRate->groupBy('sku')->map(fn ($rows, string $sku): stdClass => (object) [
            'sku' => $sku, 'quantity' => $rows->sum('quantity'), 'total' => $rows->sum('gross'),
        ])->sortByDesc('total')->take(20)->values();
        $vat = $byProductRate->groupBy(fn (stdClass $row): string => $row->tax_code.':'.$row->tax_basis_points)->map(fn ($rows): stdClass => (object) [
            'tax_code' => $rows->first()->tax_code, 'tax_basis_points' => $rows->first()->tax_basis_points,
            'net' => $rows->sum('net'), 'tax' => $rows->sum('tax'),
        ])->sortBy('tax_code')->values();

        $sales = (object) array_intersect_key($totals, array_flip(['paid', 'gross', 'net', 'tax']));
        $settlements = (object) ['entries' => $totals['settled_count'], 'fees' => $totals['settled_fees'], 'net' => $totals['settled_net']];

        return ['sales' => $sales, 'products' => $products, 'vat' => $vat, 'refunds' => $totals['refunds'],
            'refund_count' => $totals['refund_count'], 'payment_count' => $totals['payments'], 'settlements' => $settlements,
            'orders' => $totals['orders'], 'failed' => $totals['failed'], 'updated_at' => $updated, 'basis' => $basis,
            'average' => $sales->paid ? Finance::rounded($sales->gross, $sales->paid) : 0];
    }
}
