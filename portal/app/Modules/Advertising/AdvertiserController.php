<?php

namespace App\Modules\Advertising;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Checkout;
use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdvertiserController
{
    public function offer(Request $request): View
    {
        $placements = DB::table('ad_placements')->where(['enabled' => true, 'bookable' => true])->orderBy('id')->get();
        $formats = DB::table('ad_formats')->where('enabled', true)->orderBy('width', 'desc')->get();
        $products = DB::table('finance_products as p')->join('finance_prices as v', 'p.id', '=', 'v.product_id')
            ->where(['p.kind' => 'ad_campaign', 'p.state' => 'active'])->where('v.starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('v.ends_at')->orWhere('v.ends_at', '>', now()))
            ->orderByDesc('v.starts_at')->limit(30)->get(['p.name', 'p.description', 'v.gross', 'p.delivery', 'p.period_days']);

        return view('ads.offer', compact('placements', 'formats', 'products') + ['sales' => Ads::sales(), 'optOut' => $request->session()->get('ads.opt_out', false)]);
    }

    public function privacy(Request $request): RedirectResponse
    {
        $input = $request->validate(['opt_out' => 'required|boolean']);
        $request->session()->put('ads.opt_out', (bool) $input['opt_out']);

        return redirect()->route('ads.offer')->with('status', 'Zapisano preferencję pomiaru reklam dla tej sesji.');
    }

    public function index(Request $request): View
    {
        $actor = self::actor($request);
        $advertisers = Ads::advertiserQuery($actor)->orderBy('id')->limit(60)->get()->filter(function (stdClass $row) use ($actor): bool {
            if (! $row->company_id) {
                return (int) $row->owner_id === $actor->id;
            }
            $site = DB::table('company_sites')->where('id', $row->company_id)->where('state', '<>', 'suspended')->first();

            return $site && CompanyAccess::permitted($site, $actor, 'ads_read');
        });
        $sites = DB::table('company_sites as c')->where('state', '<>', 'suspended')
            ->where(fn ($q) => $q->where('owner_id', $actor->id)
                ->orWhereExists(fn ($q) => $q->selectRaw('1')->from('company_members')->whereColumn('company_id', 'c.id')
                    ->where('user_id', $actor->id)->whereNull('revoked_at')))
            ->orderBy('id')->limit(40)->get()->filter(fn (stdClass $site): bool => CompanyAccess::permitted($site, $actor, 'ads_manage'));
        $query = DB::table('ad_campaigns')->whereIn('advertiser_id', $advertisers->pluck('id'));
        $now = now()->toDateTimeString();
        $active = (clone $query)->where('state', 'approved')->where('starts_at', '<=', $now)->where('ends_at', '>', $now)
            ->where(fn ($q) => $q->where('model', 'house')->orWhereExists(fn ($q) => $q->selectRaw('1')->from('ad_bookings')
                ->whereColumn('campaign_id', 'ad_campaigns.id')->where('state', 'confirmed')))->count();
        $pending = (clone $query)->whereIn('state', ['submitted', 'changes'])->count();
        $budget = (clone $query)->selectRaw('COALESCE(SUM(budget_grosze),0) AS planned, COALESCE(SUM(spent_milli_grosze),0) AS spent,
            COALESCE(SUM(used_units),0) AS units, COALESCE(SUM(IF(model=\'pack\', GREATEST(CAST(units AS SIGNED)-used_units,0),0)),0) AS remaining_packs')->firstOrFail();
        $tab = $request->query('status');
        match ($tab) {
            'active' => $query->where('state', 'approved')->where('starts_at', '<=', $now)->where('ends_at', '>', $now),
            'scheduled' => $query->where('state', 'approved')->where('starts_at', '>', $now),
            'pending' => $query->whereIn('state', ['draft', 'submitted', 'changes', 'rejected']),
            'ended' => $query->where(fn ($q) => $q->where('ends_at', '<=', $now)->orWhereIn('state', ['ended', 'blocked'])),
            default => $query,
        };
        $campaigns = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $library = DB::table('ad_creatives')->whereIn('advertiser_id', $advertisers->pluck('id'))->orderByDesc('id')->limit(20)->get();
        $settings = Ads::settings();

        return view('ads.index', compact('advertisers', 'campaigns', 'settings', 'active', 'pending', 'budget', 'sites', 'library', 'tab'));
    }

    public function enroll(Request $request): RedirectResponse
    {
        $data = $request->validate(['public_name' => 'required|string|max:120', 'payer_name' => 'required|string|max:120',
            'company' => 'nullable|ulid', 'terms' => 'accepted']);
        AdCampaigns::enroll(self::actor($request), $data);

        return redirect()->route('ads.index')->with('status', 'Zapisano dane reklamodawcy i akceptację warunków.');
    }

    public function create(Request $request): RedirectResponse
    {
        $input = $request->validate(['advertiser' => 'required|integer', 'name' => 'required|string|max:120']);
        $actor = self::actor($request);
        $advertiser = Ads::advertiser($actor, (int) $input['advertiser'], 'ads_manage');
        $id = AdCampaigns::create($actor, $advertiser->id, $input['name']);

        return redirect()->route('ads.wizard', [$id, 1]);
    }

    public function wizard(Request $request, string $id, int $step): View
    {
        abort_unless(isset(Ads::STEPS[$step - 1]), 404);
        $actor = self::actor($request);
        $campaign = Ads::campaign($actor, $id);
        $advertiser = Ads::advertiser($actor, $campaign->advertiser_id);
        $assets = self::assets($campaign);
        $placements = DB::table('ad_placements')->where('enabled', true)->orderBy('id')->get();
        $selected = DB::table('ad_campaign_slots')->where('campaign_id', $campaign->id)->pluck('placement_id')->all();
        $targets = Finance::decode($campaign->targeting);
        $devices = Finance::decode($campaign->devices);
        $schedule = Finance::decode($campaign->schedule);
        $categories = $locations = $formats = $products = collect();
        if ($step === 4) {
            $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
            $locations = DB::table('locations')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        }
        if ($step === 6 || $step === 7) {
            $formats = DB::table('ad_formats')->where('enabled', true)->orderBy('code')->get();
        }
        if ($step >= 9 && $campaign->model !== 'house') {
            $products = DB::table('finance_products')->where(['kind' => 'ad_campaign', 'state' => 'active'])
                ->where('delivery->model', $campaign->model)->where('delivery->sale_mode', $campaign->sale_mode)->orderBy('id')->limit(25)->get();
        }
        $booking = DB::table('ad_bookings as b')->leftJoin('finance_orders as o', 'b.order_id', '=', 'o.id')
            ->where('b.campaign_id', $campaign->id)->orderByDesc('b.id')->first(['b.*', 'o.public_id as order_public_id']);
        $quotes = $step >= 9 && Ads::sales() ? $this->quotes($actor, $campaign, $products) : [];
        $days = max(1, (int) CarbonImmutable::parse($campaign->starts_at)->setTimezone('Europe/Warsaw')
            ->diffInDays(CarbonImmutable::parse($campaign->ends_at)->setTimezone('Europe/Warsaw')));
        $editable = in_array($campaign->state, ['draft', 'changes'], true)
            && ! AdBookings::occupied()->where('b.campaign_id', $campaign->id)->exists();

        return view('ads.wizard', compact('id', 'step', 'campaign', 'advertiser', 'assets', 'placements', 'selected', 'targets', 'devices',
            'schedule', 'categories', 'locations', 'formats', 'quotes', 'booking', 'days', 'editable') + ['sales' => Ads::sales()]);
    }

    public function save(Request $request, string $id, int $step): JsonResponse|RedirectResponse
    {
        abort_unless($step >= 1 && $step <= 5, 404);
        $actor = self::actor($request);
        $fields = AdCampaigns::fields($request, $step);
        $revision = DB::transaction(fn (): int => AdCampaigns::save(Ads::campaign($actor, $id, 'ads_manage', true), $step, $fields), 3);
        if ($request->expectsJson()) {
            return response()->json(['revision' => $revision]);
        }

        return redirect()->route('ads.wizard', [$id, $step + 1])->with('status', 'Zapisano szkic kampanii.');
    }

    public function upload(Request $request, string $id): RedirectResponse
    {
        $actor = self::actor($request);
        $campaign = Ads::campaign($actor, $id, 'ads_manage');
        $input = $request->validate(['format' => 'required|string|max:24', 'device' => ['required', Rule::in(['all', ...Ads::DEVICES])],
            'title' => 'required|string|max:100', 'description' => 'nullable|string|max:180', 'cta' => 'required|string|max:36',
            'alt' => 'nullable|string|max:180', 'destination' => 'required|string|max:2048', 'previous' => 'nullable|ulid',
            'image' => 'nullable|file|max:3072', 'logo' => 'nullable|file|max:1024']);
        AdMedia::upload($campaign, $actor, $input, $request->file('image'), $request->file('logo'));

        return redirect()->route('ads.wizard', [$id, 8])->with('status', 'Materiał zapisano do moderacji.');
    }

    public function attach(Request $request, string $id): RedirectResponse
    {
        $actor = self::actor($request);
        $input = $request->validate(['creative' => 'required|ulid']);
        DB::transaction(function () use ($actor, $input, $id): void {
            $campaign = Ads::campaign($actor, $id, 'ads_manage', true);
            $material = AdMedia::owned($actor, $input['creative'], 'ads_manage');
            abort_unless($material->advertiser_id === $campaign->advertiser_id && in_array($material->state, ['approved', 'submitted'], true), 404);
            abort_if(in_array($campaign->state, ['blocked', 'ended'], true), 409);
            if (DB::table('ad_campaign_creatives')->where('campaign_id', $campaign->id)->count() >= 36) {
                Ads::fail('Osiągnięto limit materiałów kampanii.');
            }
            DB::table('ad_campaign_creatives')->insertOrIgnore(['campaign_id' => $campaign->id, 'creative_id' => $material->id]);
            Ads::audit('creative.attached', $campaign->id, $actor->id, ['creative' => $material->id]);
        }, 3);

        return redirect()->route('ads.wizard', [$id, 8])->with('status', 'Dodano kreację z biblioteki.');
    }

    public function act(Request $request, string $id): RedirectResponse
    {
        $actor = self::actor($request);
        $input = $request->validate(['operation' => 'required|in:submit,pause,resume,end,copy,appeal,accept-term', 'proposal' => 'nullable|required_if:operation,accept-term|integer', 'reason' => 'nullable|required_if:operation,appeal|string|max:500']);

        return DB::transaction(function () use ($input, $actor, $id): RedirectResponse {
            $action = $input['operation'];
            if ($action === 'accept-term') {
                $row = Ads::campaign($actor, $id, 'billing_purchase');
                AdReschedules::accept($row, $actor, (int) $input['proposal']);

                return redirect()->route('ads.details', $id)->with('status', 'Zaakceptowano i potwierdzono nowy termin.');
            }
            $row = Ads::campaign($actor, $id, 'ads_manage', true);
            if ($action === 'copy') {
                return redirect()->route('ads.wizard', [AdCampaigns::copy($row, $actor), 5])->with('status', 'Sprawdź nowy termin i przygotuj osobne zamówienie.');
            }
            if ($action === 'submit') {
                AdCampaigns::submit($row, $actor);

                return redirect()->route('ads.wizard', [$id, 10])->with('status', 'Zgłoszono kampanię do moderacji.');
            }
            $state = match ($action) {
                'pause' => $row->state === 'approved' ? 'paused' : null,
                'resume' => $row->state === 'paused' && $row->ends_at > now()->toDateTimeString() ? 'approved' : null,
                'appeal' => in_array($row->state, ['rejected', 'changes'], true) ? 'submitted' : null,
                'end' => ! in_array($row->state, ['ended', 'blocked'], true) ? 'ended' : null,
                default => null,
            };
            abort_unless($state !== null, 409);
            DB::table('ad_campaigns')->where('id', $row->id)->update(['state' => $state, 'updated_at' => now()]);
            if ($state === 'ended') {
                AdBookings::releaseCart($row->id, $actor->id);
            }
            Ads::audit('campaign.'.$action, $row->id, $actor->id, ['reason' => $input['reason'] ?? null]);

            return redirect()->route('ads.details', $id)->with('status', 'Zapisano stan kampanii.');
        }, 3);
    }

    public function details(Request $request, string $id): View
    {
        $campaign = Ads::campaign(self::actor($request), $id);
        $assets = self::assets($campaign);
        $booking = DB::table('ad_bookings as b')->leftJoin('finance_orders as o', 'b.order_id', '=', 'o.id')
            ->where('b.campaign_id', $campaign->id)->orderByDesc('b.id')->first(['b.*', 'o.public_id as order_public_id', 'o.status as order_status']);
        $proposal = $booking?->state === 'review' ? DB::table('ad_reschedules')->where('booking_id', $booking->id)->latest('id')->first() : null;
        $history = DB::table('ad_audit')->where('campaign_id', $campaign->id)->orderByDesc('id')->limit(25)->get();

        return view('ads.details', compact('campaign', 'assets', 'booking', 'history', 'proposal'));
    }

    public function media(Request $request, string $creative): BinaryFileResponse
    {
        return AdMedia::response(AdMedia::owned(self::actor($request), $creative), false, $request->query('variant'));
    }

    public function calendar(Request $request): View
    {
        $input = $request->validate(['placement' => 'nullable|integer|exists:ad_placements,id', 'month' => 'nullable|date_format:Y-m',
            'days' => 'nullable|integer|between:1,90']);
        $placements = DB::table('ad_placements')->where(['enabled' => true, 'bookable' => true])->orderBy('id')->get();
        $placement = isset($input['placement']) ? $placements->firstWhere('id', $input['placement']) : $placements->first();
        $month = $input['month'] ?? now('Europe/Warsaw')->format('Y-m');
        $period = (int) ($input['days'] ?? 1);
        $first = CarbonImmutable::parse($month.'-01', 'Europe/Warsaw')->startOfDay();
        $days = [];
        if ($placement) {
            $schedule = AdBookings::occupied()->join('ad_booking_slots as s', 's.booking_id', '=', 'b.id')
                ->where('s.placement_id', $placement->id)->where('b.starts_at', '<', $first->addMonth()->addDays($period)->utc())
                ->where('b.ends_at', '>', $first->utc())->get(['b.starts_at', 'b.ends_at', 'b.sale_mode']);
            $blackouts = DB::table('ad_blackouts')->where('placement_id', $placement->id)->where('starts_at', '<', $first->addMonth()->addDays($period)->utc())
                ->where('ends_at', '>', $first->utc())->get(['starts_at', 'ends_at']);
            for ($day = $first; $day->month === $first->month; $day = $day->addDay()) {
                $from = $day->utc()->toDateTimeString();
                $until = $day->addDays($period)->utc()->toDateTimeString();
                $open = $day >= now('Europe/Warsaw')->startOfDay()
                    && ! $blackouts->contains(fn (stdClass $row): bool => $row->starts_at < $until && $row->ends_at > $from);
                $days[] = ['day' => $day->format('d.m'), 'rotation' => $open && AdBookings::fits($placement, $from, $until, 'rotation', $schedule),
                    'exclusive' => $open && AdBookings::fits($placement, $from, $until, 'exclusive', $schedule)];
            }
        }

        $offers = $placement && Ads::sales() ? DB::table('finance_prices as v')->join('finance_products as p', 'p.id', '=', 'v.product_id')
            ->where(['p.kind' => 'ad_campaign', 'p.state' => 'active', 'p.period_days' => $period])->where('v.starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('v.ends_at')->orWhere('v.ends_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('v.ad_placement_id')->orWhere('v.ad_placement_id', $placement->id))
            ->whereNull('v.category_id')->whereNull('v.ad_location_id')->whereNull('v.ad_device')
            ->orderByDesc('v.starts_at')->orderByDesc('v.id')->limit(12)->get(['p.sku', 'p.name', 'p.delivery', 'v.gross'])->unique('sku') : collect();

        return view('ads.calendar', compact('placements', 'placement', 'month', 'period', 'days', 'offers'));
    }

    public function report(Request $request, string $id): View|StreamedResponse
    {
        $campaign = Ads::campaign(self::actor($request), $id);

        return self::reportView($request, $campaign);
    }

    public static function reportView(Request $request, ?stdClass $campaign): View|StreamedResponse
    {
        $range = AdReports::range($request);
        $state = DB::table('ad_rollup_state')->where('id', 1)->firstOrFail();
        $filters = $request->validate(['placement' => 'nullable|integer|exists:ad_placements,id', 'device' => ['nullable', Rule::in(Ads::DEVICES)],
            'creative' => 'nullable|integer', 'model' => ['nullable', Rule::in(array_keys(Ads::MODELS))]]);
        $query = AdReports::query($state, $range, $campaign?->id)
            ->when(isset($filters['placement']), fn ($q) => $q->where('placement_id', $filters['placement']))
            ->when(isset($filters['device']), fn ($q) => $q->where('device', $filters['device']))
            ->when(isset($filters['creative']), fn ($q) => $q->where('creative_id', $filters['creative']))
            ->when(! $campaign && isset($filters['model']), fn ($q) => $q->whereIn('campaign_id',
                DB::table('ad_campaigns')->where('model', $filters['model'])->select('id')));
        $metrics = ($campaign->model ?? $filters['model'] ?? null) === 'cpm';

        if ($request->query('format') === 'csv') {
            return AdReports::csv($query, $metrics);
        }
        $totals = AdReports::totals(clone $query, $metrics);
        $series = (clone $query)->selectRaw('day, SUM(units) AS views, SUM(clicks) AS clicks')->groupBy('day')
            ->orderByDesc('day')->limit(31)->get()->reverse();
        $rows = $query->orderByDesc('day')->orderBy('campaign_id')->orderBy('placement_id')->orderBy('creative_id')
            ->orderBy('category_id')->orderBy('location_id')->orderBy('device')->simplePaginate(25)->withQueryString();
        $placements = DB::table('ad_placements')->pluck('label', 'id');

        return view('ads.report', compact('range', 'state', 'campaign', 'totals', 'rows', 'placements', 'series', 'filters'));
    }

    private function quotes(User $actor, stdClass $campaign, Collection $products): array
    {
        $quotes = [];
        foreach ($products as $product) {
            try {
                $price = app(Checkout::class)->quote($actor, [['sku' => $product->sku, 'target' => $campaign->public_id, 'quantity' => 1]], [], requireAdHold: false);
                $quotes[] = ['sku' => $product->sku, 'name' => $product->name, 'gross' => $price['gross'],
                    'benefits' => Finance::decode($price['items'][0]['delivery'])];
            } catch (ValidationException) {
                continue;
            }
        }

        return $quotes;
    }

    private static function assets(stdClass $campaign): Collection
    {
        return DB::table('ad_creatives as m')->join('ad_campaign_creatives as c', 'c.creative_id', '=', 'm.id')
            ->where('c.campaign_id', $campaign->id)->orderByDesc('m.id')->limit(36)->get(['m.*']);
    }

    private static function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
