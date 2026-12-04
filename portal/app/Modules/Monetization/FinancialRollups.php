<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use App\Modules\Finance\Reports;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class FinancialRollups
{
    public const MODES = ['SANDBOX', 'AUTOMATED_TEST', 'LIVE'];

    private const TOTALS = ['orders', 'failed', 'paid', 'gross', 'net', 'tax', 'payments', 'refunds',
        'refund_count', 'settled_count', 'settled_fees', 'settled_net'];

    public static function auditEvent(string $event, ?int $orderId): void
    {
        if (! $orderId || ! in_array($event, ['order.created', 'order.zero_authorized', 'payment.captured', 'payment.cancelled',
            'order.expired', 'payment.attention', 'refund.confirmed'], true)) {
            return;
        }
        $order = DB::table('finance_orders')->where('id', $orderId)->firstOrFail(['mode', 'created_at', 'paid_at']);
        $days = match ($event) {
            'refund.confirmed' => [Reports::localDate(now()->toDateTimeString())],
            'payment.captured', 'order.zero_authorized' => array_map(Reports::localDate(...), array_filter([$order->created_at, $order->paid_at])),
            default => [Reports::localDate($order->created_at)],
        };
        foreach (array_unique($days) as $day) {
            self::mark($order->mode, $day);
        }
    }

    public static function mark(string $mode, string $day): void
    {
        $revision = (string) Str::uuid();
        DB::table('mon_finance_dirty')->upsert([['mode' => $mode, 'day' => $day, 'revision' => $revision]], ['mode', 'day'], ['revision']);
    }

    public static function read(string $mode, string $from, string $until): ?array
    {
        $first = Reports::localDate($from);
        $after = Reports::localDate($until);
        if (self::bounds($first)[0] !== Carbon::parse($from)->toDateTimeString()
            || self::bounds($after)[0] !== Carbon::parse($until)->toDateTimeString() || $first >= $after) {
            return null;
        }
        $state = DB::table('mon_finance_state')->where('mode', $mode)->first();
        $cap = min($after, self::tomorrow());
        if (! $state || $state->next_day < $cap || DB::table('mon_finance_dirty')->where('mode', $mode)
            ->where('day', '>=', $first)->where('day', '<', $after)->exists()) {
            return null;
        }
        $where = static fn (string $table) => DB::table($table)->where('mode', $mode)->where('day', '>=', $first)->where('day', '<', $after);
        $totals = (array) $where('mon_finance_days')->selectRaw(implode(', ', array_map(
            static fn (string $key): string => 'COALESCE(SUM('.$key.'),0) AS '.$key, self::TOTALS,
        )))->firstOrFail();
        $items = $where('mon_finance_products')->groupBy('sku', 'tax_code', 'tax_basis_points')
            ->selectRaw('sku, tax_code, tax_basis_points, SUM(quantity) AS quantity, SUM(gross) AS gross, SUM(net) AS net, SUM(tax) AS tax')
            ->get();

        return Reports::present(array_map(intval(...), $totals), $items, $state->updated_at, 'daily');
    }

    public static function bounds(string $day): array
    {
        $local = Carbon::createFromFormat('!Y-m-d', $day, 'Europe/Warsaw');

        return [$local->copy()->utc()->toDateTimeString(), $local->addDay()->utc()->toDateTimeString()];
    }

    private static function tomorrow(): string
    {
        return now('Europe/Warsaw')->addDay()->toDateString();
    }

    public static function initialize(string $mode): stdClass
    {
        $state = DB::table('mon_finance_state')->where('mode', $mode)->first();
        if ($state) {
            return $state;
        }
        $firstOrder = DB::table('finance_orders')->where('mode', $mode)->orderBy('created_at')->value('created_at');
        $firstSettlement = DB::table('finance_settlements')->where('mode', $mode)->orderBy('settled_on')->value('settled_on');
        $initial = min(array_filter([now('Europe/Warsaw')->toDateString(), $firstOrder ? Reports::localDate($firstOrder) : null, $firstSettlement]));
        DB::table('mon_finance_state')->insertOrIgnore(['mode' => $mode, 'first_day' => $initial, 'next_day' => $initial]);

        return DB::table('mon_finance_state')->where('mode', $mode)->firstOrFail();
    }

    public static function rebuild(string $mode): void
    {
        DB::transaction(function () use ($mode): void {
            self::initialize($mode);
            $state = DB::table('mon_finance_state')->where('mode', $mode)->lockForUpdate()->firstOrFail();
            DB::table('mon_finance_state')->where('mode', $mode)->update(['next_day' => $state->first_day, 'updated_at' => null]);
        }, 3);
    }

    public function step(string $mode): bool
    {
        $state = self::initialize($mode);
        $dirty = DB::table('mon_finance_dirty')->where('mode', $mode)->where('day', '<', $state->next_day)
            ->orderBy('day')->first();
        $day = $dirty->day ?? $state->next_day;
        if ($day >= self::tomorrow()) {
            return false;
        }
        $revision = $dirty->revision ?? DB::table('mon_finance_dirty')->where(['mode' => $mode, 'day' => $day])->value('revision');
        $metrics = app(Reports::class)->source($mode, ...self::bounds($day));

        return DB::transaction(function () use ($mode, $day, $revision, $state, $metrics): bool {
            $locked = DB::table('mon_finance_state')->where('mode', $mode)->lockForUpdate()->firstOrFail();
            $dirty = DB::table('mon_finance_dirty')->where(['mode' => $mode, 'day' => $day]);
            if ($locked->next_day !== $state->next_day || (clone $dirty)->lockForUpdate()->value('revision') !== $revision) {
                return false;
            }
            $where = ['mode' => $mode, 'day' => $day];
            DB::table('mon_finance_days')->updateOrInsert($where, $metrics['totals'] + ['updated_at' => now()]);
            DB::table('mon_finance_products')->where($where)->delete();
            foreach ($metrics['items']->chunk(250) as $rows) {
                DB::table('mon_finance_products')->insert($rows->map(fn (stdClass $row): array => $where + (array) $row)->all());
            }
            $dirty->delete();
            DB::table('mon_finance_state')->where('mode', $mode)->update([
                'first_day' => min($locked->first_day, $day),
                'next_day' => $day === $locked->next_day ? Carbon::parse($day)->addDay()->toDateString() : $locked->next_day,
                'updated_at' => now(),
            ]);

            return true;
        }, 3);
    }

    public static function verifyDay(string $mode, string $day): bool
    {
        $key = ['mode' => $mode, 'day' => $day];
        $totals = (array) DB::table('mon_finance_days')->where($key)->first(self::TOTALS);
        $metrics = app(Reports::class)->source($mode, ...self::bounds($day));
        $rows = DB::table('mon_finance_products')->where($key)->get(['sku', 'tax_code', 'tax_basis_points', 'quantity', 'gross', 'net', 'tax']);
        $normalize = static fn ($items) => $items->sortBy(fn ($row) => [$row->sku, $row->tax_code, $row->tax_basis_points])
            ->map(fn ($row) => array_map(strval(...), (array) $row))->values()->all();

        return array_map(intval(...), $totals) === array_replace(array_fill_keys(self::TOTALS, 0), $metrics['totals'])
            && $normalize($rows) === $normalize($metrics['items']);
    }

    public function tick(int $deadline): void
    {
        // Bound each read on shared hosting. Large repairs can be audited in CI and local CLI.
        DB::statement('SET SESSION MAX_EXECUTION_TIME = 1800');
        try {
            $runtime = Finance::mode();
            $modes = array_intersect(array_unique([$runtime, 'LIVE', 'SANDBOX', 'AUTOMATED_TEST']), self::MODES);
            foreach ($modes as $mode) {
                for ($batch = 0; $batch < 2 && hrtime(true) + 2_000_000_000 < $deadline; $batch++) {
                    if (! $this->step($mode)) {
                        break;
                    }
                }
            }
        } catch (QueryException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 3024) {
                throw $error;
            }
            report($error);
        } finally {
            DB::statement('SET SESSION MAX_EXECUTION_TIME = 0');
        }
    }
}
