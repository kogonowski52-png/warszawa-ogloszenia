<?php

namespace App\Modules\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SearchMetrics
{
    public function record(Request $request, SearchCriteria $criteria, int $count, int $elapsed): void
    {
        if (! $this->allow($request, hash('sha256', http_build_query($criteria->persistent())))) {
            return;
        }
        $fields = [['all', '']];
        if (($query = SearchText::safeMetric((string) ($criteria->values['q'] ?? ''))) !== null) {
            $fields[] = ['query', $query];
        }
        if ($criteria->category) {
            $fields[] = ['category', $criteria->category->slug];
        }
        if ($criteria->location) {
            $fields[] = ['location', $criteria->location->slug];
        }
        foreach (array_slice(array_diff(array_keys($criteria->values), ['q', 'kategoria', 'lokalizacja', 'lat', 'lon', 'widok', 'page']), 0, 8) as $key) {
            $fields[] = ['filter', $key];
        }
        $this->store($fields, $count === 0, $elapsed);
    }

    public function interaction(Request $request, string $event, string $key): void
    {
        if ($this->allow($request, $event.':'.$key)) {
            $this->store([[$event, $key]], false, 0);
        }
    }

    /** @param list<array{string,string}> $fields */
    private function store(array $fields, bool $empty, int $elapsed): void
    {
        $day = now()->toDateString();
        $bindings = [];
        foreach ($fields as [$dimension,$key]) {
            $bindings = [...$bindings, $day, $dimension, $key, (int) $empty, min(60000, $elapsed)];
        }
        DB::statement('INSERT INTO search_daily_metrics(day,dimension,metric_key,searches,empty_results,elapsed_ms) VALUES '.
            implode(',', array_fill(0, count($fields), '(?,?,?,1,?,?)')).
            ' AS incoming ON DUPLICATE KEY UPDATE searches=search_daily_metrics.searches+1,
              empty_results=search_daily_metrics.empty_results+incoming.empty_results,
              elapsed_ms=search_daily_metrics.elapsed_ms+incoming.elapsed_ms', $bindings);
    }

    private function allow(Request $request, string $key): bool
    {
        $agent = $request->userAgent() ?? '';
        if (! config('search.metrics') || ! app()->environment('production') || $agent === ''
            || preg_match('/bot|crawl|spider|preview|headless/i', $agent)) {
            return false;
        }
        $visitor = hash_hmac('sha256', $request->session()->getId().'|'.$key, (string) config('app.key'));

        return Cache::add('search-dedup:'.$visitor, 1, 1200);
    }

    public function prune(): void
    {
        DB::table('search_daily_metrics')->where('day', '<', now()->subDays(90)->toDateString())->limit(250)->delete();
    }
}
