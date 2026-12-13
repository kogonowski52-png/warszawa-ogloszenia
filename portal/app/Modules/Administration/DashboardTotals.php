<?php

namespace App\Modules\Administration;

use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\ServiceRequests\RequestData;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DashboardTotals
{
    private const SURFACES = [
        'listings' => ['listings', 'listings.id'],
        'companies' => ['company_sites', 'c.id'],
        'requests' => ['service_requests', 'j.id'],
    ];

    /**
     * @param  key-of<self::SURFACES>  $surface
     * @return array{count:?int,expiring:?int,measured:?string}
     */
    public function read(string $surface): array
    {
        $snapshot = DB::table('admin_dashboard_totals')->where('surface', $surface)->first(['public_count', 'expiring_count', 'measured_at']);
        if ($snapshot?->measured_at !== null) {
            return ['count' => (int) $snapshot->public_count, 'expiring' => (int) $snapshot->expiring_count, 'measured' => $snapshot->measured_at];
        }
        [$table] = self::SURFACES[$surface];
        if (DB::table($table)->where('id', '>', 2000)->exists()) {
            return ['count' => null, 'expiring' => null, 'measured' => null];
        }
        $counts = $this->counts($surface, 0, 2000);

        return ['count' => (int) $counts->total, 'expiring' => (int) $counts->expiring, 'measured' => now()->toDateTimeString()];
    }

    public function tick(int $deadline): void
    {
        for ($round = 0; $round < 12 && hrtime(true) < $deadline; $round++) {
            $progress = false;
            foreach (array_keys(self::SURFACES) as $surface) {
                if (hrtime(true) >= $deadline) {
                    return;
                }
                $progress = $this->advance($surface) || $progress;
            }
            if (! $progress) {
                return;
            }
        }
    }

    /** @param key-of<self::SURFACES> $surface */
    public function advance(string $surface): bool
    {
        return DB::transaction(function () use ($surface): bool {
            [$table] = self::SURFACES[$surface];
            DB::table('admin_dashboard_totals')->insertOrIgnore(['surface' => $surface]);
            $state = DB::table('admin_dashboard_totals')->where('surface', $surface)->lockForUpdate()->firstOrFail();
            if ($state->ceiling === null && $state->measured_at !== null && $state->measured_at > now()->subMinutes(15)->toDateTimeString()) {
                return false;
            }
            $ceiling = (int) ($state->ceiling ?? DB::table($table)->max('id'));
            $after = (int) $state->cursor_id;
            $until = (int) (DB::table($table)->where('id', '>', $after)->where('id', '<=', $ceiling)
                ->orderBy('id')->offset(3999)->value('id') ?? $ceiling);
            $counts = $this->counts($surface, $after, $until);
            $total = (int) $state->pending_count + (int) $counts->total;
            $expiring = (int) $state->pending_expiring + (int) $counts->expiring;
            $values = $until === $ceiling
                ? ['ceiling' => null, 'cursor_id' => 0, 'pending_count' => 0, 'pending_expiring' => 0,
                    'public_count' => $total, 'expiring_count' => $expiring, 'measured_at' => now()]
                : ['ceiling' => $ceiling, 'cursor_id' => $until, 'pending_count' => $total, 'pending_expiring' => $expiring];
            DB::table('admin_dashboard_totals')->where('surface', $surface)->update($values);

            return true;
        }, 3);
    }

    /** @param key-of<self::SURFACES> $surface */
    private function counts(string $surface, int $after, int $until): stdClass
    {
        $column = self::SURFACES[$surface][1];
        $query = $this->projection($surface)->forceIndex('PRIMARY')->where($column, '>', $after)->where($column, '<=', $until);
        $query->selectRaw('COUNT(*) AS total');
        if ($surface === 'listings') {
            $query->selectRaw('SUM(expires_at >= ? AND expires_at <= ?) AS expiring', [now(), now()->addDays(7)]);
        } else {
            $query->selectRaw('0 AS expiring');
        }

        return $query->firstOrFail();
    }

    /** @param key-of<self::SURFACES> $surface */
    private function projection(string $surface): Builder
    {
        return match ($surface) {
            'listings' => Listing::publicCatalog()->toBase()->select([]),
            'companies' => CompanyData::publicQuery()->select([]),
            'requests' => RequestData::publicQuery()->where('j.state', 'active')->select([]),
        };
    }
}
