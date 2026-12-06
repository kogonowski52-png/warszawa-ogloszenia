<?php

namespace App\Modules\Advertising;

use App\Modules\Advertising\AdSense\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdReports
{
    private const DIMENSIONS = ['campaign_id', 'day', 'placement_id', 'creative_id', 'category_id', 'location_id', 'device'];

    private const SUMS = ['loaded', 'visible', 'clicks', 'rejected_clicks', 'invalid', 'units', 'cost_milli_grosze'];

    public static function startRebuild(): void
    {
        DB::transaction(function (): void {
            $state = DB::table('ad_rollup_state')->where('id', 1)->lockForUpdate()->firstOrFail();
            if (! $state->rebuild_generation) {
                DB::table('ad_rollup_state')->where('id', 1)->update([
                    'rebuild_generation' => $state->generation + 1, 'rebuild_cursor' => 0, 'archive_cursor' => 0,
                ]);
            }
        }, 3);
    }

    public static function step(int $size = 250): bool
    {
        return DB::transaction(function () use ($size): bool {
            $stateQuery = DB::table('ad_rollup_state')->where('id', 1);
            $state = (clone $stateQuery)->lockForUpdate()->firstOrFail();
            $events = DB::table('ad_events')->where('processed', false)->orderBy('id')->limit($size)->get();
            if ($events->isNotEmpty()) {
                self::aggregate('ad_daily', $events, $state->generation);
                if ($state->rebuild_generation) {
                    self::aggregate('ad_daily', $events->filter(fn (stdClass $row): bool => $row->id <= $state->rebuild_cursor), $state->rebuild_generation);
                }
                DB::table('ad_events')->whereIn('id', $events->pluck('id'))->update(['processed' => true]);
                $stateQuery->update(['last_event_id' => max($state->last_event_id, $events->last()->id), 'updated_at' => now()]);
            }
            if (! $state->rebuild_generation) {
                return $events->isNotEmpty();
            }
            if ($state->archive_cursor !== null) {
                $archive = DB::table('ad_daily_archive')->where('id', '>', $state->archive_cursor)->orderBy('id')->limit($size)->get();
                $rows = $archive->map(fn (stdClass $row): array => ['generation' => $state->rebuild_generation]
                    + array_intersect_key((array) $row, array_flip([...self::DIMENSIONS, ...self::SUMS])))->all();
                self::add('ad_daily', $rows);
                $stateQuery->update(['archive_cursor' => $archive->last()->id ?? null]);

                return true;
            }
            $history = DB::table('ad_events')->where('id', '>', $state->rebuild_cursor)
                ->where('processed', true)->orderBy('id')->limit($size)->get();
            if ($history->isEmpty()) {
                $stateQuery->update(['generation' => $state->rebuild_generation, 'rebuild_generation' => null, 'rebuild_cursor' => 0, 'updated_at' => now()]);
            } else {
                self::aggregate('ad_daily', $history, $state->rebuild_generation);
                $stateQuery->update(['rebuild_cursor' => $history->last()->id]);
            }

            return true;
        }, 3);
    }

    /** @param Collection<int,stdClass> $events */
    private static function aggregate(string $table, Collection $events, ?int $generation = null): void
    {
        $rows = [];
        foreach ($events as $event) {
            $key = array_intersect_key((array) $event, array_flip(self::DIMENSIONS));
            ksort($key);
            $index = implode(':', $key);
            $rows[$index] ??= ($generation !== null ? ['generation' => $generation] : []) + $key + array_fill_keys(self::SUMS, 0);
            $rows[$index]['loaded'] += (int) ($event->kind === 'loaded');
            $rows[$index]['visible'] += (int) ($event->kind === 'visible');
            $rows[$index]['clicks'] += (int) ($event->kind === 'click');
            $rows[$index]['rejected_clicks'] += (int) ($event->kind === 'click_invalid');
            $rows[$index]['invalid'] += (int) in_array($event->kind, ['invalid', 'click_invalid', 'adjustment'], true);
            $rows[$index]['units'] += $event->units;
            $rows[$index]['cost_milli_grosze'] += $event->cost_milli_grosze;
        }
        self::add($table, array_values($rows));
    }

    /** @param list<array<string,mixed>> $rows */
    private static function add(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $columns = array_keys(reset($rows));
        $batch = implode(',', array_fill(0, count($rows), '('.implode(',', array_fill(0, count($columns), '?')).')'));
        DB::statement('INSERT INTO '.$table.' ('.implode(',', $columns).') VALUES '.$batch.' ON DUPLICATE KEY UPDATE '.
            implode(',', array_map(fn (string $key): string => $key.'='.$table.'.'.$key.'+VALUES('.$key.')', self::SUMS)),
            array_merge(...array_map('array_values', $rows)));
    }

    public static function archive(int $days, int $size = 400): int
    {
        return DB::transaction(function () use ($days, $size): int {
            $state = DB::table('ad_rollup_state')->where('id', 1)->lockForUpdate()->firstOrFail();
            if ($state->rebuild_generation) {
                return 0;
            }
            // House campaigns without orders may be compacted. Billable records remain available for adjustments.
            $cutoff = now('Europe/Warsaw')->subDays($days)->toDateString();
            $eligible = static fn (): Builder => DB::table('ad_events as e')->forceIndex('ad_archive_candidates')
                ->where('e.processed', true)->where('e.day', '<', $cutoff)->where('e.cost_milli_grosze', 0);
            $campaign = DB::table('ad_campaigns as c')->where('c.model', 'house')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('ad_bookings as b')
                    ->whereColumn('b.campaign_id', 'c.id')->whereNotNull('b.order_id'))
                ->whereExists($eligible()->selectRaw('1')->whereColumn('e.campaign_id', 'c.id'))
                ->orderBy('c.id')->value('c.id');
            if ($campaign === null) {
                return 0;
            }
            $events = $eligible()->where('e.campaign_id', $campaign)->orderBy('e.day')->orderBy('e.id')->limit($size)->get(['e.*']);
            self::aggregate('ad_daily_archive', $events);

            return DB::table('ad_events')->whereIn('id', $events->pluck('id'))->delete();
        }, 3);
    }

    public function tick(int $deadline): void
    {
        AdBookings::expire();
        AdNotices::tick(min($deadline, hrtime(true) + 350_000_000));
        $state = DB::table('ad_rollup_state')->where('id', 1)->firstOrFail();
        DB::table('ad_daily')->where('generation', '<', $state->generation)->limit(400)->delete();
        DB::table('ad_events')->where('retained', true)->where('day', '<', now('Europe/Warsaw')->subDays(7)->toDateString())
            ->limit(350)->update(['identity' => null]);
        for ($count = 0; $count < 4 && hrtime(true) < $deadline; $count++) {
            if (! self::step()) {
                break;
            }
        }
        if (hrtime(true) < $deadline) {
            self::archive((int) Settings::get()->retention_days);
        }
    }

    /** @return array{from:string,until:string} */
    public static function range(Request $request): array
    {
        $data = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d']);
        $from = $data['from'] ?? now('Europe/Warsaw')->subDays(29)->toDateString();
        $until = $data['until'] ?? now('Europe/Warsaw')->toDateString();
        if ($from > $until || CarbonImmutable::parse($from)->diffInDays($until) > 366) {
            Ads::fail('Wybierz zakres do 366 dni.', 'from');
        }

        return compact('from', 'until');
    }

    /** @param array{from:string,until:string} $range */
    public static function query(stdClass $state, array $range, ?int $campaign): Builder
    {
        return DB::table('ad_daily')->where('generation', $state->generation)->whereBetween('day', [$range['from'], $range['until']])
            ->when($campaign, fn ($query) => $query->where('campaign_id', $campaign));
    }

    /** @return array<string,int|float|null> */
    public static function totals(Builder $query, bool $metrics = true): array
    {
        $totals = (array) $query->selectRaw(implode(',', array_map(fn (string $key): string => "COALESCE(SUM($key),0) AS $key", self::SUMS)))->firstOrFail();
        $totals = array_map('intval', $totals);

        return $totals + self::metrics($totals, $metrics);
    }

    /** @param array<string,mixed> $totals
     * @return array<string,int|float|null>
     */
    public static function metrics(array $totals, bool $cost = true): array
    {
        return ['raw_clicks' => (int) $totals['clicks'] + (int) $totals['rejected_clicks'], 'ctr' => $totals['units'] > 0 ? round($totals['clicks'] / $totals['units'] * 100, 4) : null,
            'ecpm' => $cost && $totals['units'] > 0 && $totals['cost_milli_grosze'] > 0 ? round($totals['cost_milli_grosze'] / $totals['units'] / 100, 4) : null,
            'ecpc' => $cost && $totals['clicks'] > 0 && $totals['cost_milli_grosze'] > 0 ? round($totals['cost_milli_grosze'] / $totals['clicks'] / 100000, 4) : null];
    }

    public static function csv(Builder $query, bool $metrics = true): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $metrics): void {
            $file = fopen('php://output', 'wb');
            if ($file === false) {
                return;
            }
            fputcsv($file, [...self::DIMENSIONS, ...self::SUMS, 'raw_clicks', 'ctr_percent', 'ecpm_pln', 'ecpc_pln'], escape: '');
            foreach ($query->orderBy('day')->orderBy('campaign_id')->limit(25000)->cursor() as $row) {
                $data = (array) $row;
                $fields = array_map(fn (string $field) => $data[$field], [...self::DIMENSIONS, ...self::SUMS]);
                fputcsv($file, [...$fields, ...self::metrics($data, $metrics)], escape: '');
            }
            fclose($file);
        }, 'statystyki-reklam.csv', ['Cache-Control' => 'private, no-store', 'Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
