<?php

namespace App\Modules\Advertising;

use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdAdmin
{
    public const TABS = [
        'powierzchnie' => ['Powierzchnie i formaty', 'inventory'],
        'moderacja' => ['Kampanie i moderacja', 'moderate'],
        'cennik' => ['Produkty i ceny', 'prices'],
        'rezerwacje' => ['Kalendarz i rezerwacje', 'inventory'],
        'ruch' => ['Nieważny ruch i audyt', 'reports'],
        'artykuly' => ['Artykuły sponsorowane', 'moderate'],
    ];

    public const ACTIONS = [
        'settings' => 'inventory', 'sales' => 'prices', 'placement' => 'inventory', 'format' => 'inventory',
        'blackout' => 'inventory', 'reschedule' => 'inventory', 'price' => 'prices', 'creative' => 'moderate', 'campaign' => 'moderate',
        'house' => 'moderate', 'sponsored' => 'moderate', 'rebuild' => 'reports', 'correct' => 'reports',
    ];

    public function index(Request $request, ?string $tab = null): View|RedirectResponse
    {
        $tabs = array_filter(self::TABS, fn (array $data): bool => Gate::allows('advertising.'.$data[1]));
        if ($tab === null) {
            abort_if($tabs === [], 403);

            return redirect()->route('admin.ads.index', array_key_first($tabs));
        }
        abort_unless(isset($tabs[$tab]), 403);
        $campaign = $tab === 'moderacja' ? ($request->validate(['kampania' => ['nullable', 'ulid']])['kampania'] ?? null) : null;
        $placements = DB::table('ad_placements')->orderBy('id')->get();
        $formats = DB::table('ad_formats')->orderBy('code')->get();
        $settings = Ads::settings();
        $rows = match ($tab) {
            'moderacja' => DB::table('ad_campaigns as c')->join('ad_advertisers as a', 'a.id', '=', 'c.advertiser_id')
                ->when($campaign, fn ($query) => $query->where('c.public_id', $campaign))
                ->select('c.*', 'a.public_name', 'a.payer_name')->orderByRaw("FIELD(c.state,'submitted','changes','rejected','draft','approved','paused','ended','blocked')")
                ->orderByDesc('c.id')->simplePaginate(15)->withQueryString(),
            'cennik' => DB::table('finance_products as p')->join('finance_prices as v', 'p.id', '=', 'v.product_id')
                ->where('p.kind', 'ad_campaign')->orderByDesc('v.id')->simplePaginate(20, ['p.*', 'v.gross', 'v.starts_at', 'v.ends_at', 'v.ad_placement_id', 'v.ad_location_id', 'v.ad_device', 'v.category_id']),
            'rezerwacje' => DB::table('ad_bookings as b')->join('ad_campaigns as c', 'c.id', '=', 'b.campaign_id')
                ->leftJoin('finance_orders as o', 'b.order_id', '=', 'o.id')->orderByDesc('b.id')
                ->simplePaginate(20, ['b.*', 'c.name', 'c.public_id', 'o.public_id as order_public_id', 'o.status as order_status']),
            'artykuly' => DB::table('ad_sponsored_briefs as b')->join('ad_advertisers as a', 'a.id', '=', 'b.advertiser_id')
                ->orderByDesc('b.id')->simplePaginate(15, ['b.*', 'a.public_name']),
            'ruch' => DB::table('ad_audit')->orderByDesc('id')->simplePaginate(25),
            default => null,
        };
        $creatives = $tab === 'moderacja' ? DB::table('ad_creatives as m')->join('ad_campaign_creatives as cm', 'cm.creative_id', '=', 'm.id')
            ->whereIn('cm.campaign_id', collect($rows->items())->pluck('id'))->orderByDesc('m.id')->get(['m.*', 'cm.campaign_id'])->groupBy('campaign_id') : collect();
        $taxes = $tab === 'cennik' ? DB::table('finance_tax_rates')->where('effective_at', '<=', now())->orderBy('id')->get() : collect();
        $blackouts = $tab === 'rezerwacje' ? DB::table('ad_blackouts')->where('ends_at', '>', now())->orderBy('starts_at')->limit(30)->get() : collect();
        $events = $tab === 'ruch' ? DB::table('ad_events')->whereIn('kind', ['invalid', 'click_invalid', 'adjustment'])->orderByDesc('id')->limit(20)
            ->get(['id', 'campaign_id', 'kind', 'reason', 'created_at']) : collect();
        $advertisers = $tab === 'artykuly' ? DB::table('ad_advertisers')->orderByDesc('id')->limit(50)->get(['id', 'public_name']) : collect();
        $reasons = $tab === 'ruch' ? DB::table('ad_events')->where('day', now('Europe/Warsaw')->toDateString())->whereIn('kind', ['invalid', 'click_invalid'])
            ->groupBy('reason')->selectRaw('reason, COUNT(*) AS quantity')->get() : collect();

        return view('ads.admin', compact('tab', 'tabs', 'placements', 'formats', 'settings', 'rows', 'creatives', 'taxes', 'blackouts', 'events', 'reasons', 'advertisers'));
    }

    public function mutate(Request $request, string $action): RedirectResponse
    {
        Gate::authorize('advertising.'.self::ACTIONS[$action]);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $reason = $request->validate(['reason' => 'required|string|min:4|max:500'])['reason'];
        if ($action === 'house') {
            $input = $request->validate(['advertiser' => 'required|integer', 'name' => 'required|string|max:120']);
            $advertiser = Ads::advertiser($actor, (int) $input['advertiser'], 'ads_manage');
            $id = AdCampaigns::create($actor, $advertiser->id, $input['name'], true);
            Ads::audit('house.created', null, $actor->id, ['campaign' => $id, 'reason' => $reason]);

            return redirect()->route('ads.wizard', [$id, 1])->with('status', 'Utworzono szkic kampanii własnej.');
        }
        DB::transaction(function () use ($request, $action, $actor, $reason): void {
            $campaign = match ($action) {
                'settings', 'sales' => $this->settings($request, $action),
                'placement' => $this->placement($request),
                'format' => $this->format($request),
                'blackout' => $this->blackout($request, $reason),
                'reschedule' => $this->reschedule($request, $actor, $reason),
                'price' => $this->price($request),
                'creative' => $this->creative($request),
                'campaign' => $this->campaign($request),
                'correct' => AdEvents::correct((int) $request->validate(['event' => 'required|integer|min:1'])['event'], $actor->id, $reason),
                'rebuild' => AdReports::startRebuild(),
                'sponsored' => SponsoredBriefs::change($request, $actor, $reason),
                default => abort(404),
            };
            Ads::audit('admin.'.$action, is_int($campaign) ? $campaign : null, $actor->id,
                ['reason' => $reason, 'id' => $request->input('id'), 'state' => $request->input('state')]);
        }, 3);

        return back()->with('status', 'Zapisano zmianę i wpis w audycie.');
    }

    public function media(Request $request, string $creative): BinaryFileResponse
    {
        return AdMedia::response(DB::table('ad_creatives')->where('public_id', $creative)->firstOrFail(), false, $request->query('variant'));
    }

    public function report(Request $request): View|StreamedResponse
    {
        return AdvertiserController::reportView($request, null);
    }

    private function settings(Request $request, string $action): void
    {
        $rules = $action === 'settings' ? ['enabled' => 'required|boolean', 'hold_minutes' => 'required|integer|between:5,45',
            'content_policy' => 'sometimes|required|string|max:1600', 'terms_version' => 'sometimes|required|string|max:24']
            : ['sales_enabled' => 'required|boolean'];
        DB::table('ad_settings')->where('id', 1)->update($request->validate($rules));
    }

    private function placement(Request $request): void
    {
        $fields = $request->validate(['id' => 'required|integer|exists:ad_placements,id', 'label' => 'required|string|max:100',
            'enabled' => 'required|boolean', 'bookable' => 'required|boolean', 'fallback_enabled' => 'required|boolean',
            'capacity' => 'required|integer|between:1,12', 'formats' => 'required|array|min:1|max:24', 'formats.*' => 'distinct|exists:ad_formats,code',
            'devices' => 'required|array|min:1|max:3', 'devices.*' => ['distinct', Rule::in(Ads::DEVICES)]]);
        $query = DB::table('ad_placements')->where('id', $fields['id']);
        $placement = (clone $query)->lockForUpdate()->firstOrFail();
        $changed = $placement->capacity !== (int) $fields['capacity']
            || array_diff(Finance::decode($placement->formats), $fields['formats']) !== []
            || array_diff(Finance::decode($placement->devices), $fields['devices']) !== [];
        if ($changed && AdBookings::occupied()->join('ad_booking_slots as s', 's.booking_id', '=', 'b.id')
            ->where('s.placement_id', $placement->id)->where('b.ends_at', '>', now())->exists()) {
            Ads::fail('Pojemność i zakontraktowane formaty lub urządzenia możesz zmienić po zakończeniu rezerwacji.');
        }
        unset($fields['id']);
        $fields['formats'] = Finance::json($fields['formats']);
        $fields['devices'] = Finance::json($fields['devices']);
        $query->update($fields);
    }

    private function format(Request $request): void
    {
        $fields = $request->validate(['id' => 'nullable|string|exists:ad_formats,code',
            'code' => ['required_without:id', 'nullable', 'regex:/\Acustom-[a-z0-9-]{2,17}\z/D', 'unique:ad_formats,code'],
            'width' => 'required_without:id|integer|between:100,1200', 'height' => 'required_without:id|integer|between:50,900',
            'label' => 'required|string|max:60', 'enabled' => 'required|boolean', 'max_bytes' => 'required|integer|between:30000,250000']);
        $metadata = array_intersect_key($fields, array_flip(['label', 'enabled', 'max_bytes']));
        if (isset($fields['id'])) {
            DB::table('ad_formats')->where('code', $fields['id'])->update($metadata);

            return;
        }
        DB::table('ad_formats')->insert($metadata + ['code' => $fields['code'], 'width' => $fields['width'], 'height' => $fields['height']]);
    }

    private function blackout(Request $request, string $reason): void
    {
        $input = $request->validate(['id' => 'required|integer|exists:ad_placements,id',
            'starts_at' => 'required|date_format:Y-m-d\TH:i', 'ends_at' => 'required|date_format:Y-m-d\TH:i']);
        $from = Ads::date($input['starts_at'])->toDateTimeString();
        $until = Ads::date($input['ends_at'])->toDateTimeString();
        if ($until <= $from || $until <= now()->toDateTimeString()) {
            Ads::fail('Podaj aktualny okres blokady.');
        }
        DB::table('ad_placements')->where('id', $input['id'])->lockForUpdate()->firstOrFail();
        DB::table('ad_blackouts')->insert(['placement_id' => $input['id'], 'starts_at' => $from, 'ends_at' => $until, 'reason' => $reason]);
    }

    private function reschedule(Request $request, User $actor, string $reason): int
    {
        Gate::authorize('finance.orders');
        $input = $request->validate(['id' => 'required|integer|exists:ad_bookings,id', 'starts_at' => 'required|date_format:Y-m-d\\TH:i']);

        return AdReschedules::propose((int) $input['id'], $actor, $input['starts_at'], $reason);
    }

    private function price(Request $request): void
    {
        $input = $request->validate(['sku' => ['required', 'regex:/\A[A-Za-z0-9_-]{2,36}\z/D'], 'name' => 'required|string|max:120',
            'description' => 'required|string|max:500', 'days' => 'required|integer|between:1,365', 'model' => 'required|in:time,pack,cpm',
            'sale_mode' => 'required|in:rotation,exclusive', 'pack_units' => ['nullable', 'required_if:model,pack', 'integer', Rule::in(Ads::PACKS)],
            'cpm_grosze' => 'nullable|required_if:model,cpm|integer|between:1,100000', 'max_budget' => 'nullable|required_if:model,cpm|integer|between:100,10000000',
            'gross' => 'required|integer|between:1,10000000', 'tax_id' => 'required|integer|exists:finance_tax_rates,id',
            'listing_promo_units' => 'nullable|integer|between:0,10', 'company_promo_units' => 'nullable|integer|between:0,10',
            'pro_days' => ['nullable', 'integer', Rule::in([0, 30, 90, 180, 365])],
            'category_id' => 'nullable|integer|exists:categories,id', 'ad_location_id' => 'nullable|integer|exists:locations,id',
            'ad_placement_id' => 'nullable|integer|exists:ad_placements,id', 'ad_device' => ['nullable', Rule::in(Ads::DEVICES)],
            'starts_at' => 'nullable|date_format:Y-m-d\TH:i', 'ends_at' => 'nullable|date_format:Y-m-d\TH:i']);
        $meta = ['model' => $input['model'], 'sale_mode' => $input['sale_mode']];
        foreach (['pack_units', 'cpm_grosze', 'max_budget'] as $name) {
            if (isset($input[$name])) {
                $meta[$name] = (int) $input[$name];
            }
        }
        foreach (['listing_promo_units', 'company_promo_units', 'pro_days'] as $name) {
            if (! empty($input[$name])) {
                $meta[$name] = (int) $input[$name];
            }
        }
        if (! AdOrders::valid($meta) || ($input['model'] === 'cpm' && $input['gross'] > $input['max_budget'])) {
            Ads::fail('Sprawdź model, limit budżetu i sposób rezerwacji.');
        }
        $from = isset($input['starts_at']) ? Ads::date($input['starts_at'])->toDateTimeString() : now()->toDateTimeString();
        $until = isset($input['ends_at']) ? Ads::date($input['ends_at'])->toDateTimeString() : null;
        if ($until !== null && $until <= $from) {
            Ads::fail('Okres obowiązywania ceny jest nieprawidłowy.');
        }
        $sku = 'ad-'.strtolower($input['sku']);
        $query = DB::table('finance_products')->where('sku', $sku);
        $product = (clone $query)->lockForUpdate()->first();
        if ($product && ($product->kind !== 'ad_campaign' || $product->period_days !== (int) $input['days']
            || Finance::decode($product->delivery) != $meta)) {
            Ads::fail('Zmiana zobowiązania wymaga nowego kodu produktu.');
        }
        $productId = $product->id ?? DB::table('finance_products')->insertGetId(['public_id' => (string) Str::ulid(), 'sku' => $sku,
            'name' => $input['name'], 'description' => $input['description'], 'kind' => 'ad_campaign', 'state' => 'active',
            'period_days' => $input['days'], 'delivery' => Finance::json($meta)]);
        DB::table('finance_prices')->insert(['product_id' => $productId, 'ad_days' => $input['days'], 'starts_at' => $from, 'ends_at' => $until]
            + array_intersect_key($input, array_flip(['gross', 'tax_id', 'category_id', 'ad_location_id', 'ad_placement_id', 'ad_device'])));
    }

    private function creative(Request $request): ?int
    {
        $data = $request->validate(['id' => 'required|integer', 'state' => 'required|in:approved,changes,rejected,blocked']);
        $campaign = DB::table('ad_campaign_creatives')->where('creative_id', $data['id'])->orderBy('campaign_id')->value('campaign_id');
        if ($campaign) {
            DB::table('ad_campaigns')->where('id', $campaign)->lockForUpdate()->firstOrFail();
        }
        $query = DB::table('ad_creatives')->where('id', $data['id']);
        $material = (clone $query)->lockForUpdate()->firstOrFail();
        if ($data['state'] === 'approved' && ! AdMedia::safeUrl($material->destination)) {
            Ads::fail('Adres docelowy nie przeszedł walidacji.');
        }
        $query->update(['state' => $data['state']]);

        return $campaign;
    }

    private function campaign(Request $request): int
    {
        $data = $request->validate(['id' => 'required|integer', 'state' => 'required|in:approved,changes,rejected,blocked',
            'weight' => 'nullable|integer|between:1,20']);
        $query = DB::table('ad_campaigns')->where('id', $data['id']);
        $campaign = (clone $query)->lockForUpdate()->firstOrFail();
        $fields = ['state' => $data['state'], 'weight' => $data['weight'] ?? $campaign->weight, 'updated_at' => now()];
        if ($data['state'] === 'approved') {
            $identity = DB::table('ad_advertisers')->where('id', $campaign->advertiser_id)->firstOrFail();
            if (! in_array($campaign->state, ['submitted', 'approved', 'blocked'], true) || $campaign->ends_at <= now()->toDateTimeString()
                || ! DB::table('ad_campaign_creatives as cm')->join('ad_creatives as m', 'cm.creative_id', '=', 'm.id')
                    ->where('cm.campaign_id', $campaign->id)->where('m.state', 'approved')->exists()) {
                Ads::fail('Zgłoszenie wymaga aktualnego terminu i zatwierdzonego materiału.');
            }
            $fields['approved_identity'] = Finance::json(['name' => $identity->public_name, 'payer' => $identity->payer_name]);
        }
        $query->update($fields);

        return $campaign->id;
    }
}
