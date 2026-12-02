<?php

namespace App\Modules\Search;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Identity\AccountAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SearchAdministration
{
    public function index(Request $request, CatalogTree $tree): View
    {
        $range = (int) ($request->validate(['days' => ['nullable', 'in:7,30,90']])['days'] ?? 30);
        $rows = DB::table('search_daily_metrics')->where('day', '>=', now()->subDays($range - 1)->toDateString());
        $report = (clone $rows)->selectRaw('dimension,metric_key,SUM(searches) AS total,SUM(empty_results) AS empty_hits,
            ROUND(SUM(elapsed_ms)/GREATEST(1,SUM(searches)),1) AS average_ms')->groupBy('dimension', 'metric_key')
            ->havingRaw("dimension <> 'query' OR SUM(searches) >= 5")
            ->orderByDesc('total')->limit(350)->get()->groupBy('dimension');
        $saved = DB::table('saved_searches')->count();
        $radii = $tree->radii();
        $synonyms = Cache::remember('search.synonyms', 300, static fn () => DB::table('search_synonyms')->pluck('equivalents', 'phrase')->all());
        $editorial = DB::table('catalog_vocabulary')->where('surface', 'editorial')->orderBy('entity_id')->get();

        return view('admin.catalog.search', compact('report', 'range', 'saved', 'radii', 'synonyms', 'editorial'));
    }

    public function settings(Request $request, CatalogTree $tree): RedirectResponse
    {
        $data = $request->validate(['radii' => ['required', 'string', 'regex:/\A[0-9, ]{1,35}\z/D']]);
        $values = array_values(array_unique(array_map('intval', explode(',', $data['radii']))));
        if (count($values) > 10 || min($values) < 1 || max($values) > 100) {
            throw ValidationException::withMessages(['radii' => 'Ustaw do dziesięciu promieni w zakresie 1–100 km.']);
        }
        sort($values);
        DB::transaction(static function () use ($request, $values): void {
            DB::table('catalog_settings')->where('id', 1)->update(['radii' => json_encode($values, JSON_THROW_ON_ERROR)]);
            AccountAudit::record('admin.search.radii', null, $request->user(), ['radii' => $values]);
        });
        $tree->invalidate();

        return to_route('admin.search')->with('notice', 'Zakresy promienia zapisane.');
    }

    public function suggestion(Request $request): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'min:3', 'max:80'], 'equivalents' => ['nullable', 'string', 'max:350'],
            'type' => ['required', 'in:editorial,synonym']]);
        $key = SearchText::fold($data['label']);
        if (strlen($key) < 3) {
            throw ValidationException::withMessages(['label' => 'Wpisz frazę o długości co najmniej trzech znaków.']);
        }
        DB::transaction(static function () use ($request, $data, $key): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            if ($data['type'] === 'synonym') {
                $terms = array_values(array_unique(array_filter(array_map(SearchText::fold(...), explode(';', $data['equivalents'] ?? '')))));
                if (count($terms) < 1 || count($terms) > 6 || array_filter($terms, static fn ($term) => strlen($term) > 60) !== []) {
                    throw ValidationException::withMessages(['equivalents' => 'Podaj od jednej do sześciu fraz rozdzielonych średnikiem.']);
                }
                DB::table('search_synonyms')->updateOrInsert(['phrase' => $key], ['equivalents' => json_encode($terms, JSON_THROW_ON_ERROR)]);
            } else {
                $entries = DB::table('catalog_vocabulary')->where('surface', 'editorial');
                $id = (clone $entries)->where('prefix', $key)->value('entity_id') ?? (int) $entries->max('entity_id') + 1;
                DB::table('catalog_vocabulary')->updateOrInsert(['surface' => 'editorial', 'prefix' => $key, 'entity_id' => $id], ['label' => $data['label']]);
            }
            AccountAudit::record('admin.search.suggestion', null, $request->user(), ['type' => $data['type'], 'term' => $key]);
        });
        Cache::forget('search.synonyms');

        return to_route('admin.search')->with('notice', 'Podpowiedź zapisana.');
    }
}
