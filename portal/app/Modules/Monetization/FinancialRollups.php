<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use App\Modules\Finance\Reports;
use Illuminate\Database\Query\Builder;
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

        return DB::transaction(function () use ($mode, $first, $after): ?array {
            $state = DB::table('mon_finance_state')->where('mode', $mode)->first();
            $cap = min($after, self::tomorrow());
            if (! $state || (! $state->rebuild_generation && ($state->next_day < $cap || DB::table('mon_finance_dirty')->where('mode', $mode)
                ->where('day', '>=', $first)->where('day', '<', $after)->exists()))) {
                return null;
            }
            $where = static fn (string $table) => DB::table($table)->where('mode', $mode)->where('generation', $state->generation)
                ->where('day', '>=', $first)->where('day', '<', min($state->next_day, $after));
            $totals = (array) $where('mon_finance_days')->selectRaw(implode(', ', array_map(
                static fn (string $key): string => 'COALESCE(SUM('.$key.'),0) AS '.$key, self::TOTALS,
            )))->firstOrFail();
            $items = $where('mon_finance_products')->groupBy('sku', 'tax_code', 'tax_basis_points')
                ->selectRaw('sku, tax_code, tax_basis_points, SUM(quantity) AS quantity, SUM(gross) AS gross, SUM(net) AS net, SUM(tax) AS tax')
                ->get();

            return Reports::present(array_map(intval(...), $totals), $items, $state->updated_at, $state->rebuild_generation ? 'daily_rebuild' : 'daily')
                + ['published_until' => $state->next_day];
        }, 3);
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
        self::initialize($mode);
        DB::transaction(function () use ($mode): void {
            $query = DB::table('mon_finance_state')->where('mode', $mode);
            $state = (clone $query)->lockForUpdate()->firstOrFail();
            if (! $state->rebuild_generation) {
                $query->update(['rebuild_generation' => $state->generation + 1, 'rebuild_next' => $state->first_day]);
            }
        }, 3);
    }

    public function step(string $mode): bool
    {
        self::initialize($mode);

        return DB::transaction(function () use ($mode): bool {
            $stateQuery = DB::table('mon_finance_state')->where('mode', $mode);
            $state = (clone $stateQuery)->lockForUpdate()->firstOrFail();
            $cursor = $state->rebuild_next ?? $state->next_day;
            $generation = $state->rebuild_generation ?? $state->generation;
            $dirty = DB::table('mon_finance_dirty')->where('mode', $mode)->where('day', '<', $cursor)->orderBy('day')->first();
            $day = $dirty->day ?? $cursor;
            if ($day >= self::tomorrow()) {
                return $this->publishGeneration($stateQuery, $state, $cursor);
            }
            $key = ['mode' => $mode, 'generation' => $generation, 'day' => $day];
            $changed = DB::table('mon_finance_dirty')->where(['mode' => $mode, 'day' => $day]);
            $revision = (clone $changed)->lockForUpdate()->value('revision');
            $workQuery = DB::table('mon_finance_work')->where('mode', $mode);
            $work = (clone $workQuery)->first();
            if (! $work || $work->day !== $day || $work->generation !== $generation || $work->revision !== $revision) {
                DB::table('mon_finance_work_items')->where('mode', $mode)->delete();
                $new = $key + ['revision' => $revision, 'phase' => 0, 'cursor_at' => null, 'cursor_id' => 0,
                    'totals' => Finance::json(array_fill_keys(self::TOTALS, 0))];
                $workQuery->updateOrInsert(['mode' => $mode], $new);
                $work = (object) $new;
            }
            if (! FinancialRollupBatch::advance($work)) {
                return true;
            }
            FinancialRollupBatch::publish($key, $work);
            $changed->delete();
            $next = $day === $cursor ? Carbon::parse($day)->addDay()->toDateString() : $cursor;
            $stateQuery->update(['first_day' => min($state->first_day, $day)] + ($state->rebuild_generation
                ? ['rebuild_next' => $next] : ['next_day' => $next, 'updated_at' => now()]));
            $this->publishGeneration($stateQuery, $state, $next);

            return true;
        }, 3);
    }

    private function publishGeneration(Builder $query, stdClass $state, string $next): bool
    {
        if (! $state->rebuild_generation || $next < self::tomorrow() || DB::table('mon_finance_dirty')->where('mode', $state->mode)->where('day', '<', $next)->exists()) {
            return false;
        }
        $query->update(['generation' => $state->rebuild_generation, 'next_day' => $next, 'rebuild_generation' => null, 'rebuild_next' => null, 'updated_at' => now()]);
        foreach (['mon_finance_days', 'mon_finance_products'] as $table) {
            DB::table($table)->where('mode', $state->mode)->where('generation', '<', $state->rebuild_generation)->limit(100)->delete();
        }

        return true;
    }

    public static function verifyDay(string $mode, string $day): bool
    {
        $key = ['mode' => $mode, 'day' => $day, 'generation' => self::initialize($mode)->generation];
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
                $generation = self::initialize($mode)->generation;
                foreach (['mon_finance_days', 'mon_finance_products'] as $table) {
                    DB::table($table)->where('mode', $mode)->where('generation', '<', $generation)->limit(100)->delete();
                }
                for ($batch = 0; $batch < 3 && hrtime(true) + 350_000_000 < $deadline; $batch++) {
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
