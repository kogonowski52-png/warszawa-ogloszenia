<?php

namespace App\Modules\Finance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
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
        $orders = DB::table('finance_orders')->where('mode', $mode)->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw("COUNT(*) AS total, SUM(paid_at IS NULL AND status IN ('cancelled', 'expired', 'review')) AS failed")->firstOrFail();
        $paid = DB::table('finance_orders')->where('mode', $mode)->where('paid_at', '>=', $from)->where('paid_at', '<', $until);
        $sales = $paid->selectRaw('COUNT(*) AS paid, SUM(gross) AS gross, SUM(net) AS net, SUM(tax) AS tax')->firstOrFail();
        $refunds = DB::table('finance_refunds as r')->join('finance_payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.mode', $mode)->where('r.confirmed_at', '>=', $from)->where('r.confirmed_at', '<', $until)->sum('r.gross');
        $settlements = DB::table('finance_settlements')->where('mode', $mode)->where('settled_on', '>=', self::localDate($from))
            ->where('settled_on', '<', self::localDate($until))->selectRaw('COUNT(*) AS entries, SUM(fee) AS fees, SUM(net) AS net')->firstOrFail();
        $byProductRate = DB::table('finance_orders as o')->join('finance_items as i', 'i.order_id', '=', 'o.id')
            ->where('o.mode', $mode)->where('o.paid_at', '>=', $from)->where('o.paid_at', '<', $until)
            ->groupBy('i.sku', 'i.tax_code', 'i.tax_basis_points')
            ->selectRaw('i.sku, i.tax_code, i.tax_basis_points, SUM(i.quantity) AS quantity, SUM(i.gross) AS gross, SUM(i.net) AS net, SUM(i.tax) AS tax')
            ->get();
        $products = $byProductRate->groupBy('sku')->map(fn ($rows, string $sku): stdClass => (object) [
            'sku' => $sku, 'quantity' => $rows->sum('quantity'), 'total' => $rows->sum('gross'),
        ])->sortByDesc('total')->take(20)->values();
        $vat = $byProductRate->groupBy(fn (stdClass $row): string => $row->tax_code.':'.$row->tax_basis_points)->map(fn ($rows): stdClass => (object) [
            'tax_code' => $rows->first()->tax_code, 'tax_basis_points' => $rows->first()->tax_basis_points,
            'net' => $rows->sum('net'), 'tax' => $rows->sum('tax'),
        ])->sortBy('tax_code')->values();

        return ['sales' => $sales, 'products' => $products, 'vat' => $vat, 'refunds' => $refunds,
            'settlements' => $settlements, 'orders' => (int) $orders->total, 'failed' => (int) $orders->failed,
            'average' => $sales->paid ? Finance::rounded((int) $sales->gross, (int) $sales->paid) : 0];
    }
}
