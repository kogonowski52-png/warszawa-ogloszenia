<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class FinancialRollupBatch
{
    private const SIZE = 400;

    private const COLUMNS = ['mode', 'sku', 'tax_code', 'tax_basis_points', 'quantity', 'gross', 'net', 'tax'];

    public static function advance(stdClass $work): bool
    {
        $totals = Finance::decode($work->totals);
        [$from, $until] = FinancialRollups::bounds($work->day);
        while ($work->phase < 4) {
            $phase = $work->phase;
            $rows = self::rows($work, $from, $until);
            self::add($work->mode, $phase, $rows, $totals);
            if ($rows->count() === self::SIZE) {
                $last = $rows->last();
                $work->cursor_at = $last->cursor_at;
                $work->cursor_id = $last->id;
                break;
            }
            $work->cursor_at = null;
            $work->cursor_id = 0;
            $work->phase++;
        }
        $work->totals = Finance::json($totals);
        DB::table('mon_finance_work')->where('mode', $work->mode)->update([
            'phase' => $work->phase, 'cursor_at' => $work->cursor_at, 'cursor_id' => $work->cursor_id, 'totals' => $work->totals,
        ]);

        return $work->phase === 4;
    }

    /** @return Collection<int,stdClass> */
    private static function rows(stdClass $work, string $from, string $until): Collection
    {
        [$query, $timestamp, $id, $fields] = match ($work->phase) {
            0 => [DB::table('finance_orders')->where('mode', $work->mode), 'created_at', 'id', ['paid_at', 'status']],
            1 => [DB::table('finance_orders')->where('mode', $work->mode), 'paid_at', 'id', ['gross', 'net', 'tax']],
            2 => [DB::table('finance_refunds as r')->join('finance_payments as p', 'p.id', '=', 'r.payment_id')->where('p.mode', $work->mode),
                'r.confirmed_at', 'r.id', ['r.gross']],
            3 => [DB::table('finance_settlements')->where('mode', $work->mode), 'settled_on', 'id', ['fee', 'net']],
            default => throw new \LogicException('Nieznany etap agregacji.'),
        };
        $query->when($work->phase === 3, fn (Builder $part): Builder => $part->where($timestamp, $work->day),
            fn (Builder $part): Builder => $part->where($timestamp, '>=', $from)->where($timestamp, '<', $until));

        return $query->when($work->cursor_at, fn (Builder $query) => $query->where(fn (Builder $cursor) => $cursor
            ->where($timestamp, '>', $work->cursor_at)->orWhere(fn (Builder $same) => $same->where($timestamp, $work->cursor_at)->where($id, '>', $work->cursor_id))))
            ->orderBy($timestamp)->orderBy($id)->limit(self::SIZE)->get([$id.' as id', $timestamp.' as cursor_at', ...$fields]);
    }

    /** @param Collection<int,stdClass> $rows
     * @param  array<string,int>  $totals
     */
    private static function add(string $mode, int $phase, Collection $rows, array &$totals): void
    {
        foreach ($rows as $row) {
            switch ($phase) {
                case 0:
                    $totals['orders'] = (int) ($totals['orders'] + 1);
                    $totals['failed'] = (int) ($totals['failed'] + (int) (! $row->paid_at && in_array($row->status, ['cancelled', 'expired', 'review'], true)));
                    break;
                case 1:
                    $totals['paid'] = (int) ($totals['paid'] + 1);
                    $totals['gross'] = (int) ($totals['gross'] + $row->gross);
                    $totals['net'] = (int) ($totals['net'] + $row->net);
                    $totals['tax'] = (int) ($totals['tax'] + $row->tax);
                    $totals['payments'] = (int) ($totals['payments'] + (int) ($row->gross > 0));
                    break;
                case 2:
                    $totals['refund_count'] = (int) ($totals['refund_count'] + 1);
                    $totals['refunds'] = (int) ($totals['refunds'] + $row->gross);
                    break;
                case 3:
                    $totals['settled_count'] = (int) ($totals['settled_count'] + 1);
                    $totals['settled_fees'] = (int) ($totals['settled_fees'] + $row->fee);
                    $totals['settled_net'] = (int) ($totals['settled_net'] + $row->net);
                    break;
            }
        }
        if ($phase === 1 && $rows->isNotEmpty()) {
            self::items($mode, $rows->pluck('id')->all());
        }
    }

    /** @param list<int> $orderIds */
    private static function items(string $mode, array $orderIds): void
    {
        $products = DB::table('finance_items')->whereIn('order_id', $orderIds)
            ->groupBy('sku', 'tax_code', 'tax_basis_points')
            ->selectRaw('? AS mode, sku, tax_code, tax_basis_points, SUM(quantity) AS quantity, SUM(gross) AS gross, SUM(net) AS net, SUM(tax) AS tax', [$mode])->get();
        foreach ($products->chunk(250) as $chunk) {
            $schema = implode(',', self::COLUMNS);
            $slots = implode(',', array_fill(0, $chunk->count(), '(?,?,?,?,?,?,?,?)'));
            DB::statement("INSERT INTO mon_finance_work_items ($schema) VALUES $slots AS incoming ON DUPLICATE KEY UPDATE
                quantity=mon_finance_work_items.quantity+incoming.quantity, gross=mon_finance_work_items.gross+incoming.gross,
                net=mon_finance_work_items.net+incoming.net, tax=mon_finance_work_items.tax+incoming.tax",
                array_merge(...array_map(fn (stdClass $row): array => array_values((array) $row), $chunk->values()->all())));
        }
    }

    /** @param array{mode:string,generation:int,day:string} $key */
    public static function publish(array $key, stdClass $work): void
    {
        DB::table('mon_finance_days')->updateOrInsert($key, Finance::decode($work->totals) + ['updated_at' => now()]);
        DB::table('mon_finance_products')->where($key)->delete();
        DB::table('mon_finance_products')->insertUsing(['generation', 'day', ...self::COLUMNS],
            DB::table('mon_finance_work_items')->where('mode', $work->mode)->selectRaw('? AS generation, ? AS day', [$key['generation'], $key['day']])->addSelect(self::COLUMNS));
        DB::table('mon_finance_work_items')->where('mode', $work->mode)->delete();
        DB::table('mon_finance_work')->where('mode', $work->mode)->delete();
    }
}
