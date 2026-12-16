<?php

namespace App\Modules\Advertising;

use App\Modules\Advertising\AdSense\Privacy;
use App\Modules\Finance\Finance;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

final class AdDelivery
{
    /** @var array<string,list<string>> */
    private const SURFACES = [
        'home' => ['home', 'home-between', 'home-local', 'home-side', 'home-mobile'],
        'search' => ['listing-search-top', 'listing-search', 'listing-search-side', 'listing-search-native', 'listing-search-row'],
        'listing' => ['listing-detail', 'listing-detail-side', 'listing-detail-bottom'],
        'categories' => ['listing-categories'],
        'catalog.category' => ['catalog-category', 'catalog-category-top', 'catalog-category-side'],
        'catalog.combination' => ['catalog-category', 'catalog-category-top', 'catalog-category-side'],
        'catalog.location' => ['catalog-location'],
        'companies.index' => ['directory-inline'],
        'companies.category' => ['directory-inline'],
        'companies.location' => ['directory-inline'],
        'companies.show' => ['company-profile-inline'],
        'jobs.index' => ['jobs-home-inline', 'jobs-results-inline'],
        'jobs.landing' => ['jobs-category-inline', 'jobs-location-inline'],
        'jobs.show' => ['jobs-detail-inline'],
        'cms.index' => ['cms-topic-inline'],
        'cms.show' => ['cms-article-inline', 'cms-article-side', 'cms-guide-inline', 'cms-topic-inline'],
    ];

    public static function surface(string $route, string $code): bool
    {
        return in_array($code, self::SURFACES[$route] ?? [], true);
    }

    /** @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    public function slot(Request $request, string $code, array $context): ?array
    {
        $route = $request->route()?->getName();
        $available = self::SURFACES[$route] ?? [];
        if (! config('portal.features.advertising') || ! in_array($code, $available, true)
            || ($route === 'cms.show' && ! $request->attributes->getBoolean('cms.ad_eligible'))) {
            return null;
        }
        try {
            $key = 'ads.batch.'.hash('sha256', Finance::json([$route, $context['category'] ?? null, $context['location'] ?? null]));
            if (! $request->attributes->has($key)) {
                $request->attributes->set($key, $this->batch($request, $available, $context));
            }

            return $request->attributes->get($key)[$code] ?? null;
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    /** @param list<string> $codes
     * @param  array<string,mixed>  $context
     * @return array<string,array<string,mixed>>
     */
    public function batch(Request $request, array $codes, array $context = []): array
    {
        if (! Ads::settings()->enabled) {
            return [];
        }
        $target = self::context($context);
        if (! $target['allowed']) {
            return [];
        }
        $device = self::device($request);
        $tracking = self::allows($request);
        $placements = DB::table('ad_placements as p')->whereIn('code', $codes)->whereJsonContains('devices', $device)
            ->where('enabled', true)->whereNotExists(self::blackout(...))->get()->keyBy('id');
        if ($placements->isEmpty()) {
            return [];
        }
        $eligible = self::campaigns()->forceIndex('ad_campaign_delivery')->join('ad_campaign_slots as slot', 'slot.campaign_id', '=', 'c.id')
            ->whereIn('slot.placement_id', $placements->keys())->whereJsonContains('c.devices', $device)
            ->where(fn ($query) => $query->where('c.model', 'house')->orWhereExists(self::paid(...)))
            ->when(! $tracking, fn ($query) => $query->whereIn('c.model', ['time', 'house']))
            ->selectRaw('/*+ JOIN_PREFIX(c, slot) */ c.*, slot.placement_id')->selectRaw("ROW_NUMBER() OVER (PARTITION BY slot.placement_id ORDER BY (c.model = 'house'), c.id DESC) AS priority_row");
        $campaigns = DB::query()->fromSub($eligible, 'eligible')->where('priority_row', '<=', 48)->get()->filter(
            fn (stdClass $row): bool => self::matches($row, $target) && self::hasBudget($row) && self::paced($row)
        );
        if ($campaigns->isEmpty()) {
            return [];
        }
        $materials = self::materials()->whereIn('cm.campaign_id', $campaigns->pluck('id')->unique())
            ->whereIn('m.device', ['all', $device])->orderBy('m.id')->get(['m.*', 'cm.campaign_id'])->groupBy('campaign_id');
        $result = [];
        foreach ($campaigns->groupBy('placement_id') as $id => $options) {
            $placement = $placements[$id];
            $formats = Finance::decode($placement->formats);
            $choices = [];
            foreach ($options as $campaign) {
                if ($campaign->model === 'house' && ! $placement->fallback_enabled) {
                    continue;
                }
                $rows = ($materials[$campaign->id] ?? collect())->filter(fn (stdClass $m): bool => in_array($m->format, $formats, true) && AdMedia::fits($m, $device));
                $replaced = $rows->pluck('previous_id')->filter()->all();
                $current = $rows->reject(fn (stdClass $m): bool => in_array($m->id, $replaced, true))->values();
                if ($current->isNotEmpty()) {
                    $choices[] = [$campaign, $current];
                }
            }
            if ($choices === []) {
                continue;
            }
            [$campaign, $creative] = self::pick($choices);
            $token = self::ticket($request, $campaign, $creative, $placement, $target, $device, $tracking);
            $result[$placement->code] = ['campaign' => $campaign, 'creative' => $creative, 'placement' => $placement,
                'device' => $device, 'identity' => Finance::decode($campaign->approved_identity),
                'image' => $creative->storage_key ? route('ads.media.public', ['key' => $token]) : null,
                'click' => route('ads.click', ['key' => $token]),
                'logo' => $creative->logo_key ? route('ads.media.public', ['key' => $token, 'variant' => 'logo']) : null,
                'event' => $tracking ? route('ads.event') : null, 'token' => $tracking ? $token : null];
        }

        return $result;
    }

    public static function device(Request $request): string
    {
        $agent = (string) $request->userAgent();
        if (preg_match('/ipad|tablet|kindle|silk|android(?!.*mobile)/i', $agent)) {
            return 'tablet';
        }

        return $request->header('Sec-CH-UA-Mobile') === '?1' || preg_match('/mobile|iphone|ipod/i', $agent) ? 'mobile' : 'desktop';
    }

    public static function allows(Request $request): bool
    {
        return $request->hasSession() && ! $request->session()->get('ads.opt_out', false)
            && Privacy::choices($request)['measurement'] !== false && self::browserAllowed($request);
    }

    public static function browserAllowed(Request $request): bool
    {
        return $request->header('DNT') !== '1' && $request->header('Sec-GPC') !== '1'
            && ! preg_match('/bot|crawl|spider|preview|headless|curl|wget/i', (string) $request->userAgent());
    }

    public static function hasSurface(string $route): bool
    {
        return isset(self::SURFACES[$route]);
    }

    /** @param array<string,mixed> $data
     * @return array{category:int, location:int, categories:list<int>, locations:list<int>, allowed:bool}
     */
    public static function context(array $data): array
    {
        $records = ['categories' => $data['category'] ?? null, 'locations' => $data['location'] ?? null];
        $lineage = [];
        foreach ($records as $table => $value) {
            $id = is_int($value) ? $value : ($value ? (int) DB::table($table)->where('slug', $value)->where('is_active', true)->value('id') : 0);
            $lineage[$table] = Ads::ancestors($table, $id);
        }
        $allowed = $lineage['categories'] === [] || ! DB::table('categories')->whereIn('id', $lineage['categories'])
            ->where('ad_policy', '<>', 'allowed')->exists();

        return ['category' => $lineage['categories'][0] ?? 0, 'location' => $lineage['locations'][0] ?? 0,
            'categories' => $lineage['categories'], 'locations' => $lineage['locations'], 'allowed' => $allowed];
    }

    public static function campaigns(): Builder
    {
        return DB::table('ad_campaigns as c')->join('ad_advertisers as a', 'a.id', '=', 'c.advertiser_id')
            ->leftJoin('company_sites as cs', 'cs.id', '=', 'a.company_id')
            ->join('users as u', 'u.id', '=', DB::raw('COALESCE(cs.owner_id,a.owner_id)'))
            ->where('u.status', 'active')->whereNotNull('u.email_verified_at')
            ->where(fn ($query) => $query->whereNull('a.company_id')->orWhere('cs.state', 'published'))
            ->where('c.state', 'approved')->whereNotNull('c.approved_identity')
            ->where('c.starts_at', '<=', now())->where('c.ends_at', '>', now());
    }

    private static function blackout(Builder $query): void
    {
        $query->selectRaw('1')->from('ad_blackouts as ab')->whereColumn('ab.placement_id', 'p.id')
            ->where('ab.starts_at', '<=', now())->where('ab.ends_at', '>', now());
    }

    private static function paid(Builder $query): void
    {
        $query->selectRaw('1')->from('ad_bookings as b')->join('ad_booking_slots as bs', 'b.id', '=', 'bs.booking_id')
            ->join('finance_orders as o', 'b.order_id', '=', 'o.id')->whereColumn('b.campaign_id', 'c.id')
            ->whereColumn('bs.placement_id', 'slot.placement_id')->where('b.state', 'confirmed')
            ->whereNotNull('o.paid_at')->whereIn('o.status', ['fulfilled', 'partially_refunded'])->where('o.mode', Finance::mode())
            ->where('o.delivery_status', 'done')->where('b.starts_at', '<=', now())->where('b.ends_at', '>', now());
    }

    private static function materials(): Builder
    {
        return DB::table('ad_creatives as m')->join('ad_formats as f', 'm.format', '=', 'f.code')
            ->join('ad_campaign_creatives as cm', 'm.id', '=', 'cm.creative_id')
            ->where('f.enabled', true)->where('m.state', 'approved');
    }

    /** @param array<string,mixed> $context */
    public static function matches(stdClass $campaign, array $context): bool
    {
        $target = Finance::decode($campaign->targeting);
        foreach (['categories', 'locations'] as $group) {
            $required = $target[$group] ?? [];
            if (($required !== [] && ! array_intersect($required, $context[$group]))
                || array_intersect($target['excluded_'.$group] ?? [], $context[$group])) {
                return false;
            }
        }
        $schedule = Finance::decode($campaign->schedule);
        $local = now('Europe/Warsaw');
        $days = $schedule['weekdays'] ?? [];

        return ($days === [] || in_array($local->dayOfWeekIso, $days, true))
            && $local->hour >= ($schedule['start'] ?? 0) && $local->hour < ($schedule['end'] ?? 24);
    }

    public static function hasBudget(stdClass $row): bool
    {
        return (! $row->units || $row->used_units < $row->units)
            && (! $row->daily_units || $row->daily_key !== now('Europe/Warsaw')->toDateString() || $row->daily_used < $row->daily_units)
            && ($row->model !== 'cpm' || ($row->cpm_grosze > 0 && $row->spent_milli_grosze + $row->cpm_grosze <= $row->budget_grosze * 1000));
    }

    private static function paced(stdClass $row): bool
    {
        $limit = match ($row->model) {
            'pack' => $row->units,
            'cpm' => $row->cpm_grosze ? intdiv($row->budget_grosze * 1000, $row->cpm_grosze) : 0,
            default => 0,
        };
        if ($limit < 100) {
            return true;
        }
        $from = CarbonImmutable::parse($row->starts_at)->timestamp;
        $until = CarbonImmutable::parse($row->ends_at)->timestamp;
        $progress = max(0, now()->timestamp - $from) / max(1, $until - $from);

        return $row->used_units < ceil($limit * min(1, $progress + .1));
    }

    /** @param list<array{stdClass,Collection<int,stdClass>}> $choices
     * @return array{stdClass,stdClass}
     */
    private static function pick(array $choices): array
    {
        $direct = array_filter($choices, fn (array $candidate): bool => $candidate[0]->model !== 'house');
        $pool = $direct ?: $choices;
        $ticket = random_int(1, array_sum(array_map(fn (array $candidate): int => (int) $candidate[0]->weight, $pool)));
        foreach ($pool as [$campaign, $materials]) {
            $ticket -= $campaign->weight;
            if ($ticket <= 0) {
                return [$campaign, $materials->random()];
            }
        }

        throw new \LogicException('Pusta pula kreacji.');
    }

    /** @param array<string,mixed> $context */
    private static function ticket(Request $request, stdClass $campaign, stdClass $material, stdClass $slot, array $context, string $device, bool $tracking): string
    {
        $day = now('Europe/Warsaw')->toDateString();

        return Crypt::encryptString(Finance::json(['id' => (string) Str::ulid(), 'at' => now()->timestamp, 'campaign' => $campaign->id,
            'creative' => $material->id, 'placement' => $slot->id, 'cat' => $context['category'], 'loc' => $context['location'],
            'device' => $device, 'day' => $day, 'identity' => $tracking ? self::identity($request, $day) : null]));
    }

    public static function identity(Request $request, string $day): string
    {
        return hash_hmac('sha256', 'ad:'.$day.':'.$request->session()->getId(), (string) config('app.key'));
    }

    /** @return array<string,mixed>|null */
    public static function readTicket(mixed $token): ?array
    {
        if (! is_string($token) || strlen($token) > 1600) {
            return null;
        }
        try {
            $data = Finance::decode(Crypt::decryptString($token));
        } catch (DecryptException|\JsonException) {
            return null;
        }
        $age = now()->timestamp - ($data['at'] ?? 0);

        return $age >= 0 && $age <= 600 && isset($data['id'], $data['campaign'], $data['creative'], $data['placement']) ? $data : null;
    }

    /** @param array<string,mixed> $ticket */
    public static function creative(array $ticket, bool $live = true): ?stdClass
    {
        if ($live && ! self::live($ticket)) {
            return null;
        }

        return self::materials()->where('cm.campaign_id', $ticket['campaign'])->where('m.id', $ticket['creative'])->first(['m.*']);
    }

    /** @param array<string,mixed> $ticket */
    public static function live(array $ticket): ?stdClass
    {
        if (! config('portal.features.advertising') || ! Ads::settings()->enabled) {
            return null;
        }
        $target = self::context(['category' => $ticket['cat'], 'location' => $ticket['loc']]);
        if (! $target['allowed']) {
            return null;
        }
        $row = self::campaigns()->join('ad_campaign_slots as slot', 'slot.campaign_id', '=', 'c.id')
            ->join('ad_placements as p', 'p.id', '=', 'slot.placement_id')->where('c.id', $ticket['campaign'])
            ->where('p.id', $ticket['placement'])->where('p.enabled', true)->whereNotExists(self::blackout(...))
            ->whereJsonContains('c.devices', $ticket['device'])->whereJsonContains('p.devices', $ticket['device'])
            ->where(fn ($query) => $query->where(fn ($house) => $house->where('c.model', 'house')->where('p.fallback_enabled', true))
                ->orWhereExists(self::paid(...)))->first(['c.*', 'p.formats as placement_formats']);

        return $row && self::matches($row, $target) ? $row : null;
    }
}
