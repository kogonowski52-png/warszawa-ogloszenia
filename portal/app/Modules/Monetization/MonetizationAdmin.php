<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class MonetizationAdmin
{
    public const TABS = [
        'raporty' => 'reports', 'promocje' => 'promotions', 'uprawnienia' => 'entitlements',
        'ustawienia' => 'settings', 'agregaty' => 'rebuild',
    ];

    public const ACTIONS = [
        'settings' => 'settings', 'tier' => 'settings', 'promotion' => 'promotions',
        'grant' => 'entitlements', 'revoke' => 'entitlements', 'rebuild' => 'rebuild', 'verify' => 'rebuild',
    ];

    public function index(Request $request, string $tab = 'raporty'): View
    {
        Gate::authorize('monetization.'.self::TABS[$tab]);
        $input = $request->validate(['mode' => ['nullable', Rule::in(FinancialRollups::MODES)],
            'month' => ['nullable', 'regex:/\A20[2-9][0-9]-(0[1-9]|1[0-2])\z/D']]);
        $mode = $input['mode'] ?? (Finance::mode() === 'DISABLED' ? 'LIVE' : Finance::mode());
        $month = $input['month'] ?? now('Europe/Warsaw')->format('Y-m');
        $settings = Monetization::settings();
        $data = match ($tab) {
            'raporty' => SubscriptionReports::forMonth($mode, $month),
            'promocje' => DB::table('mon_promotions as p')->leftJoin('listings as l', 'l.id', '=', 'p.listing_id')
                ->leftJoin('company_sites as c', 'c.id', '=', 'p.company_id')->latest('p.id')->simplePaginate(20, ['p.*', 'l.title', 'c.name']),
            'uprawnienia' => DB::table('mon_credits')->latest('id')->simplePaginate(20),
            'agregaty' => DB::table('mon_finance_state')->orderBy('mode')->get(),
            default => DB::table('company_tiers')->orderByRaw("FIELD(code,'free','premium','business','pro')")->get(),
        };
        $audit = $tab === 'raporty' ? collect() : DB::table('mon_audit')->latest('id')->limit(20)->get(['action', 'created_at', 'entity_id']);

        return view('monetization.admin', compact('tab', 'mode', 'month', 'settings', 'data', 'audit'));
    }

    public function mutate(Request $request, string $action): RedirectResponse
    {
        Gate::authorize('monetization.'.self::ACTIONS[$action]);
        $actor = (int) $request->user()->id;
        $mode = $request->validate(['mode' => ['nullable', Rule::in(FinancialRollups::MODES)]])['mode'] ?? null;
        if ($action === 'verify') {
            $day = $request->validate(['day' => 'required|date_format:Y-m-d'])['day'];
            abort_unless($mode !== null, 422);
            $matches = FinancialRollups::verifyDay($mode, $day);
            Monetization::audit('rollups.verified', $actor, null, compact('mode', 'day', 'matches'));

            return back()->with('notice', $matches ? 'Agregat odpowiada rejestrowi źródłowemu.' : 'Wykryto rozbieżność lub brakuje przeliczenia dnia.');
        }
        DB::transaction(function () use ($request, $action, $actor, $mode): void {
            match ($action) {
                'settings' => $this->settings($request, $actor),
                'tier' => $this->tier($request, $actor),
                'promotion' => $this->promotion($request, $actor),
                'grant' => $this->grant($request, $actor),
                'revoke' => $this->revoke($request, $actor),
                'rebuild' => $this->rebuild($mode, $actor),
                default => abort(404),
            };
        }, 3);

        return back()->with('notice', 'Zapisano operację i jej historię.');
    }

    private function settings(Request $request, int $actor): void
    {
        $data = $request->validate([
            'trial_enabled' => 'required|boolean', 'trial_days' => 'required|integer|in:7,14,30',
            'referral_enabled' => 'required|boolean', 'referral_min_gross' => 'required|integer|between:100,10000000',
            'referral_units' => 'required|integer|between:1,20', 'referral_wait_days' => 'required|integer|between:14,90',
            'analytics' => 'required|boolean', 'slots' => 'required|array:home,search,category,location,directory,specialty,company_location,company_home',
            'slots.*' => 'required|integer|between:0,4',
        ]);
        DB::table('mon_settings')->where('id', 1)->lockForUpdate()->firstOrFail();
        $data['trial_enabled'] = (bool) $data['trial_enabled'];
        $data['referral_enabled'] = (bool) $data['referral_enabled'];
        $data['analytics'] = (bool) $data['analytics'];
        $data['trial_days'] = (int) $data['trial_days'];
        DB::table('mon_settings')->where('id', 1)->update(['options' => Finance::json($data)]);
        Monetization::audit('settings.changed', $actor, 1, $data);
    }

    private function tier(Request $request, int $actor): void
    {
        $options = ['portfolio', 'members', 'services', 'prices', 'branches', 'gallery'];
        $rules = ['code' => 'required|in:free,premium,business,pro', 'label' => 'required|string|max:60',
            'features' => 'required|array:portfolio,members,services,prices,branches,gallery,extended,analytics,hide_ads'];
        foreach ($options as $name) {
            $rules['features.'.$name] = 'required|integer|between:0,250';
        }
        foreach (['extended', 'analytics', 'hide_ads'] as $name) {
            $rules['features.'.$name] = 'required|boolean';
        }
        $data = $request->validate($rules);
        $features = array_map(intval(...), $data['features']);
        foreach (['extended', 'analytics', 'hide_ads'] as $name) {
            $features[$name] = (bool) $features[$name];
        }
        DB::table('company_tiers')->where('code', $data['code'])->update(['label' => $data['label'], 'rules' => Finance::json($features)]);
        Monetization::audit('tier.changed', $actor, null, ['tier' => $data['code'], 'features' => $features]);
    }

    private function promotion(Request $request, int $actor): void
    {
        $data = $request->validate(['id' => 'required|integer', 'operation' => 'required|in:pause,resume,cancel', 'reason' => 'required|string|max:400']);
        Promotions::operate($data['id'], $data['operation'], $actor, $data['reason']);
    }

    private function grant(Request $request, int $actor): void
    {
        $data = $request->validate(['user' => 'required|ulid|exists:users,public_id', 'days' => 'required|integer|between:1,365',
            'units' => 'required|integer|between:1,250', 'category_id' => 'nullable|integer|exists:categories,id',
            'listing' => 'nullable|ulid', 'variant' => ['nullable', Rule::in(array_keys(Catalogue::LISTING_PROMOTIONS))],
            'reason' => 'required|string|max:400']);
        $owner = (int) DB::table('users')->where('public_id', $data['user'])->where('status', 'active')->value('id');
        abort_unless($owner > 0, 422);
        if (isset($data['listing'])) {
            $listing = Listing::query()->where('public_id', $data['listing'])->where('owner_id', $owner)->lockForUpdate()->firstOrFail();
            Promotions::requireEligible($listing, null, $owner);
            abort_unless(isset($data['variant']) && in_array((int) $data['days'], [1, 3, 7, 14, 30], true), 422);
            $id = Promotions::create('admin:'.Str::uuid(), $owner, $listing, null, $data['variant'], $data['days'] * 24, null);
        } else {
            $id = Credits::grant('admin:'.Str::uuid(), null, $owner, null, $data['category_id'] ?? null, 'publication', $data['units'], $data['days']);
        }
        Monetization::audit('benefit.manual', $actor, $id, ['owner' => $owner, 'reason' => $data['reason']]);
    }

    private function revoke(Request $request, int $actor): void
    {
        $data = $request->validate(['id' => 'required|integer', 'reason' => 'required|string|max:400']);
        $row = DB::table('mon_credits')->where('id', $data['id'])->lockForUpdate()->firstOrFail();
        abort_unless($row->finance_item_id === null && $row->revoked_at === null, 409);
        DB::table('mon_credits')->where('id', $row->id)->update(['remaining' => 0, 'revoked_at' => now()]);
        Monetization::audit('benefit.revoked', $actor, $row->id, ['reason' => $data['reason']]);
    }

    private function rebuild(?string $mode, int $actor): void
    {
        abort_unless($mode !== null, 422);
        FinancialRollups::rebuild($mode);
        Monetization::audit('rollups.rebuild', $actor, null, ['mode' => $mode]);
    }
}
