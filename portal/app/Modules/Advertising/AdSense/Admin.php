<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Advertising\AdDelivery;
use App\Modules\Advertising\AdReports;
use App\Modules\Advertising\Ads;
use App\Modules\Users\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class Admin
{
    public const REVIEW_TYPES = ['listing' => 'Ogłoszenie', 'company' => 'Firma', 'job' => 'Zlecenie', 'cms' => 'Treść redakcyjna'];

    public function index(Request $request): View
    {
        $configure = Gate::allows('adsense.configure');
        $moderate = Gate::allows('adsense.moderate');
        $reports = Gate::allows('adsense.reports');
        abort_unless($configure || $moderate || $reports, 403);
        $settings = Settings::get();
        $placements = $configure ? DB::table('ad_placements as p')->join('adsense_placements as a', 'a.placement_id', '=', 'p.id')
            ->orderBy('p.id')->get(['p.id', 'p.code', 'p.label', 'p.enabled as available', 'a.enabled', 'a.unit']) : collect();
        $routes = $configure ? DB::table('adsense_routes')->orderBy('route')->get() : collect();
        $categories = $moderate ? DB::table('categories as c')->leftJoin('adsense_categories as a', 'a.category_id', '=', 'c.id')
            ->where('c.is_active', true)->orderBy('c.name')->simplePaginate(20, ['c.id', 'c.name', 'c.slug', 'c.ad_policy', 'a.allowed'], 'kategorie')->withQueryString() : null;
        $subject = $moderate ? $request->validate(['type' => 'nullable|in:listing,company,job,cms', 'public_id' => 'nullable|ulid']) : [];
        $review = isset($subject['type'], $subject['public_id']) ? Policy::revision($subject['type'], $subject['public_id']) : null;
        $previousDecision = $review ? DB::table('adsense_reviews')->where([
            'resource_type' => $subject['type'], 'resource_id' => $review['id'], 'revision' => $review['revision'],
        ])->first() : null;
        $rows = $reports ? DB::table('adsense_daily')->where('publisher', $settings->publisher)
            ->orderByDesc('day')->orderBy('currency')->simplePaginate(31, ['*'], 'raport')->withQueryString() : null;
        $storage = $reports ? DB::table('information_schema.TABLES')->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->whereIn('TABLE_NAME', ['ad_events', 'ad_daily', 'ad_daily_archive', 'adsense_daily'])
            ->get(['TABLE_NAME as name', 'TABLE_ROWS as rows', DB::raw('(DATA_LENGTH + INDEX_LENGTH) AS bytes')]) : collect();

        return view('adsense.admin', compact('settings', 'configure', 'moderate', 'reports', 'placements', 'routes',
            'categories', 'subject', 'review', 'previousDecision', 'rows', 'storage') + [
                'cmp' => Settings::cmpUrl($settings), 'api' => Reports::apiConfigured(),
                'liveApproved' => (bool) config('adsense.live_approved'),
                'publicUrl' => $review ? Policy::publicUrl($subject['type'], $subject['public_id']) : null,
            ]);
    }

    public function update(Request $request, string $action): RedirectResponse
    {
        Gate::authorize(in_array($action, ['category', 'review'], true) ? 'adsense.moderate' : 'adsense.configure');
        $reason = $request->validate(['reason' => 'required|string|min:4|max:500'])['reason'];
        DB::transaction(function () use ($request, $action, $reason): void {
            $detail = match ($action) {
                'settings' => $this->settings($request),
                'placement' => $this->placement($request),
                'route' => $this->route($request),
                'category' => $this->category($request),
                'review' => $this->review($request),
                default => abort(404),
            };
            Ads::audit('adsense.'.$action, null, self::actor($request)->id, ['reason' => $reason, ...$detail]);
        }, 3);

        return back()->with('notice', 'Zapisano ustawienie AdSense.');
    }

    public function adsTxt(): Response
    {
        $publisher = Settings::get()->publisher;
        abort_unless(Settings::publisher($publisher), 404);

        return response('google.com, '.$publisher.', DIRECT, f08c47fec0942fa0'."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ads.txt"',
        ]);
    }

    public function report(Request $request, Reports $reports, string $source): RedirectResponse
    {
        $publisher = Settings::get()->publisher;
        abort_unless(Settings::publisher($publisher), 422);
        $range = AdReports::range($request);
        $data = $request->validate(['currency' => 'required|regex:/\A[A-Z]{3}\z/',
            'report_csv' => $source === 'csv' ? 'required|file|max:512' : 'prohibited']);
        $count = $source === 'api' ? $reports->fromApi($publisher, $data['currency'], $range)
            : $reports->fromCsv($publisher, $data['currency'], $request->file('report_csv'), $range);
        Ads::audit('adsense.report.'.$source, null, self::actor($request)->id, $range + ['rows' => $count, 'currency' => $data['currency']]);

        return back()->with('notice', 'Zapisano wiersze raportu: '.$count.'.');
    }

    /** @return array<string,mixed> */
    private function settings(Request $request): array
    {
        $data = $request->validate([
            'mode' => 'required|in:off,test,live', 'publisher' => 'nullable|regex:/\Apub-\d{16}\z/',
            'fallback_order' => 'required|in:house_first,adsense_first',
            'cmp_id' => 'nullable|integer|between:1,4095',
            'cmp_path' => ['nullable', 'regex:#\A/[a-zA-Z0-9_-][a-zA-Z0-9/._?=&%-]{0,249}\z#'],
            'retention_days' => 'required|integer|between:30,365',
        ]);
        if ($data['mode'] === 'live' && (! config('adsense.live_approved') || ! app()->environment('production')
            || ! Settings::publisher($data['publisher'] ?? null) || empty($data['cmp_id'])
            || ! Settings::cmpUrl((object) ['cmp_path' => $data['cmp_path'] ?? null]))) {
            Ads::fail('Tryb LIVE wymaga zatwierdzenia po stronie hostingu, identyfikatora wydawcy oraz certyfikowanego CMP.', 'mode');
        }
        DB::table('adsense_settings')->where('id', 1)->update($data);

        return ['mode' => $data['mode'], 'fallback_order' => $data['fallback_order']];
    }

    /** @return array<string,mixed> */
    private function placement(Request $request): array
    {
        $data = $request->validate(['id' => 'required|integer|exists:adsense_placements,placement_id', 'enabled' => 'required|boolean',
            'unit' => 'nullable|regex:/\A\d{1,20}\z/']);
        DB::table('adsense_placements')->where('placement_id', $data['id'])
            ->update(['enabled' => $data['enabled'], 'unit' => $data['unit'] ?? null]);

        return ['placement_id' => $data['id'], 'enabled' => $data['enabled']];
    }

    /** @return array<string,mixed> */
    private function route(Request $request): array
    {
        $data = $request->validate(['route' => 'required|exists:adsense_routes,route', 'enabled' => 'required|boolean']);
        abort_unless(AdDelivery::hasSurface($data['route']), 422);
        DB::table('adsense_routes')->where('route', $data['route'])->update(['enabled' => $data['enabled']]);

        return $data;
    }

    /** @return array<string,mixed> */
    private function category(Request $request): array
    {
        $data = $request->validate(['id' => 'required|integer|exists:categories,id', 'allowed' => 'required|in:inherit,0,1']);
        if ($data['allowed'] === 'inherit') {
            DB::table('adsense_categories')->where('category_id', $data['id'])->delete();
        } else {
            DB::table('adsense_categories')->updateOrInsert(['category_id' => $data['id']], ['allowed' => $data['allowed']]);
        }

        return $data;
    }

    /** @return array<string,mixed> */
    private function review(Request $request): array
    {
        $data = $request->validate(['type' => 'required|in:listing,company,job,cms', 'public_id' => 'required|ulid',
            'revision' => 'required|regex:/\A[a-f0-9]{64}\z/', 'approved' => 'required|boolean']);
        Policy::review($data['type'], $data['public_id'], $data['revision'], (bool) $data['approved']);

        return $data;
    }

    private static function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
