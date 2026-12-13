<?php

namespace App\Modules\Administration;

use App\Modules\Advertising\AdReports;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * @phpstan-type Metric array{label:string,value:?int,icon:string,delta:?int,money:bool,measured:?string}
 * @phpstan-type Series array{label:string,values:array<string,int>,money:bool}
 * @phpstan-type Snapshot array{metrics:list<Metric>,series:list<Series>,updated:string,lastCron:?string}
 */
final class DashboardRead
{
    private const ABILITIES = ['users.read', 'listings.manage', 'listings.reports', 'companies.moderate',
        'companies.verify', 'requests.moderate', 'monetization.reports', 'advertising.reports', 'finance.orders', 'admin.queue'];

    public function __construct(private DashboardTotals $totals) {}

    /** @return Snapshot */
    public function read(User $actor, AdminPeriod $period): array
    {
        $rights = array_fill_keys(array_filter(self::ABILITIES, $actor->can(...)), true);
        if ($actor->can('admin.metrics')) {
            $rights += array_fill_keys(['listings.manage', 'companies.moderate', 'requests.moderate', 'advertising.reports'], true);
        }
        $key = 'admin.dashboard.v2.'.hash('sha256', implode('|', [
            $period->from->toDateString(), $period->until->toDateString(), implode(',', array_keys($rights)),
        ]));

        return Cache::remember($key, 120, fn (): array => $this->snapshot($rights, $period));
    }

    /** @param array<string,true> $rights @return Snapshot */
    private function snapshot(array $rights, AdminPeriod $period): array
    {
        $metrics = [];
        $series = [];
        if (isset($rights['users.read'])) {
            $metrics[] = $this->metric('Aktywne konta', DB::table('users')->where('status', 'active')->count(), 'user');
            $this->activity($metrics, $series, $period, 'Rejestracje', 'user', 'users', 'created_at');
        }
        if (isset($rights['listings.manage'])) {
            $listing = $this->totals->read('listings');
            $metrics[] = $this->metric('Widoczne ogłoszenia', $listing['count'], 'list', measured: $listing['measured']);
            $metrics[] = $this->metric('Ogłoszenia do moderacji', DB::table('listings')->where('status', 'awaiting_moderation')->count(), 'clipboard');
            $metrics[] = $this->metric('Wygasają w ciągu 7 dni', $listing['expiring'], 'clock', measured: $listing['measured']);
            $this->activity($metrics, $series, $period, 'Publikacje ogłoszeń', 'list', 'listings', 'published_at');
            $categories = DB::table('listings as l')->join('categories as c', 'c.id', '=', 'l.category_id')
                ->where('l.published_at', '>=', $period->from->utc())
                ->where('l.published_at', '<', $period->until->utc())
                ->selectRaw('c.name, COUNT(*) AS quantity')->groupBy('c.id', 'c.name')->orderByDesc('quantity')->limit(8)->pluck('quantity', 'name');
            $series[] = $this->series('Aktywność kategorii', $categories->map(static fn ($n): int => (int) $n)->all());
        }
        if (isset($rights['listings.reports'])) {
            $metrics[] = $this->metric('Otwarte zgłoszenia ogłoszeń', DB::table('listing_reports')->whereIn('status', ['open', 'appealed'])->count(), 'shield');
        }
        if (isset($rights['companies.moderate'])) {
            $companies = $this->totals->read('companies');
            $metrics[] = $this->metric('Opublikowane firmy', $companies['count'], 'building', measured: $companies['measured']);
            $this->activity($metrics, $series, $period, 'Publikacje firm', 'building', 'company_sites', 'published_at');
        }
        if (isset($rights['companies.verify'])) {
            $metrics[] = $this->metric('Firmy do weryfikacji', DB::table('company_cases')->where('kind', 'verify')->whereIn('state', ['pending', 'details'])->count(), 'check');
        }
        if (isset($rights['requests.moderate'])) {
            $requests = $this->totals->read('requests');
            $metrics[] = $this->metric('Aktywne zlecenia', $requests['count'], 'briefcase', measured: $requests['measured']);
            $this->activity($metrics, $series, $period, 'Publikacje zleceń', 'briefcase', 'service_requests', 'published_at');
        }
        if (isset($rights['monetization.reports'])) {
            $subscriptions = DB::table('company_grants')->where('origin', 'subscription');
            $metrics[] = $this->metric('Aktywne abonamenty', (clone $subscriptions)->whereNull('revoked_at')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())->distinct()->count('company_id'), 'tag');
            $series[] = $this->series('Początki okresów abonamentu', $this->dailyCounts($this->range($subscriptions, 'starts_at', $period), 'starts_at', $period));
            $this->activity($metrics, $series, $period, 'Starty promowań', 'crown', 'mon_promotions', 'starts_at');
        }
        if (isset($rights['advertising.reports'])) {
            $metrics[] = $this->metric('Aktywne kampanie własne', DB::table('ad_campaigns')->where('state', 'approved')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())->count(), 'megaphone');
            $state = DB::table('ad_rollup_state')->where('id', 1)->first();
            if ($state !== null) {
                $ads = AdReports::query($state, $period->days(), null);
                $series[] = $this->series('Widoczne emisje reklam własnych', $this->dailySum(clone $ads, 'visible'));
                $series[] = $this->series('Kliknięcia reklam własnych', $this->dailySum($ads, 'clicks'));
            }
        }
        if (isset($rights['finance.orders'])) {
            $this->finance($metrics, $series, $period);
        }
        $lastCron = null;
        if (isset($rights['admin.queue'])) {
            $metrics[] = $this->metric('Nieudane zadania kolejki', DB::table('failed_jobs')->count(), 'clock');
            $lastCron = DB::table('admin_cron_runs')->where('status', 'success')->latest('finished_at')->value('finished_at');
        }

        return ['metrics' => $metrics, 'series' => $series, 'updated' => now(config('portal.display_timezone'))->format('d.m.Y H:i:s'), 'lastCron' => $lastCron];
    }

    /** @param list<Metric> $metrics @param list<Series> $series */
    private function activity(array &$metrics, array &$series, AdminPeriod $period, string $label, string $icon, string $table, string $column): void
    {
        $query = $this->range(DB::table($table), $column, $period);
        $days = $this->dailyCounts($query, $column, $period);
        $total = array_sum($days);
        $previous = $this->range(DB::table($table), $column, $period->comparison())->count();
        $metrics[] = $this->metric($label, $total, $icon, $total - $previous);
        $series[] = $this->series($label, $days);
    }

    /** @param list<Metric> $metrics @param list<Series> $series */
    private function finance(array &$metrics, array &$series, AdminPeriod $period): void
    {
        $mode = config('portal.demo') ? 'AUTOMATED_TEST' : 'LIVE';
        $state = DB::table('mon_finance_state')->where('mode', $mode)->first(['generation', 'updated_at']);
        if ($state === null || $state->updated_at === null) {
            return;
        }
        $query = DB::table('mon_finance_days')->where('mode', $mode)->where('generation', $state->generation);
        $current = (clone $query)->whereBetween('day', array_values($period->days()));
        $previous = $query->whereBetween('day', array_values($period->comparison()->days()));
        foreach ([
            'paid' => ['Opłacone zamówienia', false],
            'gross' => ['Sprzedaż brutto', true],
            'net' => ['Sprzedaż netto', true],
            'refunds' => ['Zwrócone środki', true],
        ] as $column => [$label, $money]) {
            $days = $this->dailySum(clone $current, $column);
            $total = array_sum($days);
            $metrics[] = $this->metric($label, $total, 'bag', $total - (int) (clone $previous)->sum($column), $money);
            if ($column === 'gross' || $column === 'refunds') {
                $series[] = $this->series($label, $days, $money);
            }
        }
    }

    private function range(Builder $query, string $column, AdminPeriod $period): Builder
    {
        [$from, $until] = $period->utc();

        return $query->where($column, '>=', $from)->where($column, '<', $until);
    }

    /** @return array<string,int> */
    private function dailyCounts(Builder $query, string $column, AdminPeriod $period): array
    {
        [$from, $until] = $period->utc();
        $transitions = $period->from->timezone->getTransitions($from->timestamp, $until->timestamp);
        $first = $transitions[0]['offset'] ?? $period->from->offset;
        $changes = array_reverse(array_slice($transitions ?: [], 1));
        $bindings = [];
        $offset = '?';
        if ($changes !== []) {
            $offset = 'CASE ';
            foreach ($changes as $change) {
                $offset .= "WHEN {$column} >= ? THEN ? ";
                $bindings[] = gmdate('Y-m-d H:i:s', $change['ts']);
                $bindings[] = $change['offset'];
            }
            $offset .= 'ELSE ? END';
        }
        $bindings[] = $first;

        return $query->selectRaw("DATE(TIMESTAMPADD(SECOND, {$offset}, {$column})) AS day, COUNT(*) AS value", $bindings)
            ->groupBy('day')->orderBy('day')->get()->mapWithKeys(fn (stdClass $row): array => [$row->day => (int) $row->value])->all();
    }

    /** @return array<string,int> */
    private function dailySum(Builder $query, string $column): array
    {
        return $query->selectRaw("day, SUM({$column}) AS value")->groupBy('day')->orderBy('day')->get()
            ->mapWithKeys(fn (stdClass $row): array => [(string) $row->day => (int) $row->value])->all();
    }

    /** @return Metric */
    private function metric(string $label, ?int $value, string $icon, ?int $delta = null, bool $money = false, ?string $measured = null): array
    {
        return compact('label', 'value', 'icon', 'delta', 'money', 'measured');
    }

    /** @param array<string,int> $values @return Series */
    private function series(string $label, array $values, bool $money = false): array
    {
        return compact('label', 'values', 'money');
    }
}
