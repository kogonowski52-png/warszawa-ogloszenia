<?php

namespace App\Modules\Companies;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Core\InstallationProfile;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionAnalytics;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\Search\MapSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CompanyPublic
{
    public function __construct(private CompanyCatalog $catalog, private CatalogTree $tree, private CompanyImages $images) {}

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function category(Request $request, string $category, ?string $location = null): View
    {
        return $this->directory($request, $category, $location);
    }

    public function location(Request $request, string $location): View
    {
        return $this->directory($request, null, $location);
    }

    private function directory(Request $request, ?string $category = null, ?string $location = null): View
    {
        $criteria = $this->catalog->criteria($request, $category, $location);
        $filters = Arr::except($criteria['filters'], ['page']);
        $rows = $this->catalog->matching($criteria)->select('c.id', 'c.public_id', 'c.slug', 'c.name', 'c.location_id', 'c.category_id',
            'c.verified_until', 'c.rating_count', 'c.rating_total', 'c.has_portfolio')
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(c.public_data, '$.tagline')) AS tagline")->simplePaginate(18)->appends($filters);
        $logos = DB::table('company_assets')->whereIn('company_id', array_column($rows->items(), 'id'))->where('kind', 'logo')
            ->whereNotNull('published_at')->get(['company_id', 'public_id'])->keyBy('company_id');
        $canonical = $this->catalog->landing($criteria['category'], $criteria['location']);
        $title = implode(' · ', array_filter([$criteria['category']->name ?? 'Katalog firm', $criteria['location']?->name]));
        $locationNames = CompanyData::locations();
        $allowed = CompanyData::categories();
        $categories = $this->tree->nodes('category')->where('is_active', true)->filter(static fn ($row) => isset($allowed[$row->id]));
        $places = $this->tree->places();
        $mode = $filters['widok'] ?? 'grid';
        $origin = isset($criteria['location']->reference_latitude, $criteria['location']->reference_longitude)
            ? [(float) $criteria['location']->reference_latitude, (float) $criteria['location']->reference_longitude]
            : InstallationProfile::current()->center();
        $mapOptions = MapSettings::client();
        $noindex = $rows->isEmpty() || $request->has('page') || Arr::except($filters, ['kategoria', 'lokalizacja']) !== []
            || (($category === null && $location === null) && $filters !== [])
            || ($criteria['category'] !== null && ! $criteria['category']->seo_indexable)
            || ($criteria['location'] !== null && ! $criteria['location']->seo_indexable);

        $surfaces = match (true) {
            $criteria['category'] !== null => ['specialty', 'directory'],
            $criteria['location'] !== null => ['company_location', 'directory'],
            default => ['directory'],
        };
        $sponsored = $mode === 'map' || $request->has('page') || $rows->isEmpty() ? collect()
            : PromotionInventory::select($this->catalog->matching($criteria, sorted: false), 'companies', $surfaces);

        return view('companies.directory', compact('rows', 'logos', 'title', 'canonical', 'filters', 'locationNames', 'categories',
            'places', 'mode', 'origin', 'mapOptions', 'noindex', 'sponsored'));
    }

    public function map(Request $request): JsonResponse
    {
        abort_unless(config('search.maps.enabled'), 404);
        $company = $request->validate(['firma' => ['nullable', 'ulid']])['firma'] ?? null;
        $bounds = $request->validate(['south' => ['required', 'numeric', 'between:50,55'], 'north' => ['required', 'numeric', 'between:50,55', 'gt:south'],
            'west' => ['required', 'numeric', 'between:17,25'], 'east' => ['required', 'numeric', 'between:17,25', 'gt:west']]);
        if ((float) $bounds['north'] - (float) $bounds['south'] > 1.8 || (float) $bounds['east'] - (float) $bounds['west'] > 2.8) {
            throw ValidationException::withMessages(['north' => 'Przybliż mapę do obszaru portalu.']);
        }
        $query = $this->catalog->matching($this->catalog->criteria($request), sorted: false)
            ->when($company !== null, static fn ($q) => $q->where('c.public_id', $company))->whereBetween('c.lat', [$bounds['south'], $bounds['north']])->whereBetween('c.lng', [$bounds['west'], $bounds['east']])
            ->select('c.public_id', 'c.slug', 'c.name', 'c.lat', 'c.lng', 'c.location_id')->orderByDesc('c.id')->limit(121)->get();
        $places = CompanyData::locations();
        $points = $query->take(120)->map(static fn ($row) => ['lat' => (float) $row->lat, 'lon' => (float) $row->lng, 'count' => 1,
            'label' => $places[$row->location_id] ?? $row->name, 'url' => CompanyData::url($row), 'title' => $row->name])->all();

        return response()->json(['count' => count($points), 'points' => $points, 'limited' => $query->count() > 120]);
    }

    public function show(Request $request, string $company): View|RedirectResponse
    {
        $site = $this->fromSlug($company);
        if (CompanyData::slug($site) !== $company) {
            return redirect()->to(CompanyData::url($site), 301);
        }
        CompanyMetrics::view($request, $site, 'profile');
        CompanyMetrics::view($request, $site, 'visitor');
        $plan = CompanyPlans::active($site->id);
        $profile = $this->content($site);
        $promotedService = DB::table('mon_promotions as p')->join('company_entries as e', 'e.id', '=', 'p.entry_id')
            ->where('p.company_id', $site->id)->where('p.authority_id', $site->owner_id)->where('p.state', 'running')
            ->where('p.starts_at', '<=', now())->where('p.ends_at', '>', now())->whereNotNull('e.public_data')->whereNull('e.removed_at')
            ->orderBy('p.id')->first(['p.id', 'p.public_id', 'e.title', DB::raw("'service' AS surface")]);
        $reviewCursor = $request->validate(['opinie' => ['nullable', 'string', 'max:220', 'regex:/\A[A-Za-z0-9_-]+\z/']])['opinie'] ?? null;
        $cursor = Cursor::fromEncoded($reviewCursor);
        if ($reviewCursor !== null) {
            $parameters = $cursor?->toArray() ?? [];
            abort_unless(is_string($parameters['r.published_at'] ?? null)
                && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?\z/', $parameters['r.published_at'])
                && is_int($parameters['r.id'] ?? null) && $parameters['r.id'] > 0, 422, 'Nieprawidłowa strona opinii.');
        }
        $reviews = DB::table('company_reviews as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->where(['r.company_id' => $site->id, 'r.state' => 'published'])->orderByDesc('r.published_at')->orderByDesc('r.id')
            ->select('r.*', 'u.name as author')->cursorPaginate(8, cursorName: 'opinie', cursor: $cursor);
        $reviewAssets = DB::table('company_assets')->whereIn('review_id', array_column($reviews->items(), 'id'))->whereNotNull('published_at')
            ->orderBy('public_position')->get(['review_id', 'public_id', 'public_label'])->groupBy('review_id');
        $reputation = CompanyData::decode($site->rating_summary);
        $locations = CompanyData::locations();
        $categoryNames = CompanyData::categories();
        $available = $request->user() && DB::table('company_favorites')->where(['company_id' => $site->id, 'user_id' => $request->user()->id])->exists();
        $listings = Listing::publicCatalog()->where('owner_id', $site->owner_id)->where(static fn ($q) => $q->where('company_site_id', $site->id)
            ->orWhere(static fn ($legacy) => $legacy->whereNull('company_site_id')->where('company_id', $site->profile_user_id)
                ->whereNotNull('company_id')))->orderByDesc('published_at')->limit(6)->get();
        $related = CompanyData::publicQuery()->where('c.category_id', $site->category_id)->where('c.location_id', $site->location_id)
            ->where('c.id', '<>', $site->id)->select('c.slug', 'c.public_id', 'c.name')->orderByDesc('c.rating_rank')->limit(3)->get();
        $verified = $site->verified_until && $site->verified_until > now()->toDateTimeString();
        $checks = CompanyData::decode(DB::table('company_cases')->where(['company_id' => $site->id, 'kind' => 'verify', 'state' => 'approved'])
            ->where('expires_at', '>', now())->orderByDesc('id')->value('checks'));
        $days = CompanyHours::status($profile['data']);
        $mapOptions = MapSettings::client();
        $structure = CompanySeo::profile($site, $profile['data'], $profile['cover'], $profile['entries']->get('service', collect()), $locations);

        return view('companies.profile', compact('site', 'plan', 'reviews', 'reviewAssets', 'reputation', 'locations', 'categoryNames', 'available', 'listings', 'related',
            'verified', 'checks', 'days', 'mapOptions', 'structure', 'promotedService') + $profile);
    }

    public function detail(Request $request, string $company, string $entry): View|RedirectResponse
    {
        $site = $this->fromSlug($company);
        if (CompanyData::slug($site) !== $company) {
            return to_route('companies.detail', [CompanyData::slug($site), $entry], 301);
        }
        $item = DB::table('company_entries')->where(['company_id' => $site->id, 'public_id' => $entry])
            ->whereIn('kind', ['service', 'project'])->whereNotNull('public_data')->first();
        abort_unless($item !== null, 404);
        CompanyMetrics::view($request, $site, $item->kind === 'project' ? 'portfolio' : 'service', $entry);
        $fields = CompanyData::decode($item->public_data);
        $photos = DB::table('company_assets')->where('entry_id', $item->id)->whereNotNull('published_at')
            ->orderByRaw("public_label='main' DESC")->orderBy('public_position')->get(['public_id', 'public_label']);
        $locations = CompanyData::locations();
        $linkedServices = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => 'service'])->whereIn('public_id', $fields['services'] ?? [])
            ->whereNotNull('public_data')->get(['public_id', 'public_data']);

        return view('companies.detail', compact('site', 'item', 'fields', 'photos', 'locations', 'linkedServices'));
    }

    public function image(string $company, string $asset, string $size): BinaryFileResponse
    {
        return $this->images->deliver(CompanyData::published($company), $asset, $size, public: true);
    }

    public function track(Request $request, string $company): Response
    {
        $kind = $request->validate(['event' => ['required', 'in:phone,website']])['event'];
        $site = CompanyData::published($company);
        abort_unless($kind === 'phone' ? $site->has_phone : $site->has_website, 404);
        CompanyMetrics::view($request, $site, $kind);

        return response()->noContent();
    }

    public function favorite(Request $request, string $company): RedirectResponse
    {
        $site = CompanyData::published($company);
        $data = $request->validate(['action' => ['required', 'in:add,remove']]);
        $keys = ['company_id' => $site->id, 'user_id' => $request->user()->id];
        if ($data['action'] === 'add') {
            if (DB::table('company_favorites')->insertOrIgnore($keys + ['created_at' => now()])) {
                PromotionAnalytics::attribute($request, 'favorites', company: $site->id);
            }
        } else {
            DB::table('company_favorites')->where($keys)->delete();
        }

        return redirect()->to(CompanyData::url($site));
    }

    public function favorites(Request $request): View
    {
        $sites = CompanyData::publicQuery()->join('company_favorites as f', 'f.company_id', '=', 'c.id')
            ->where('f.user_id', $request->user()->id)->orderByDesc('f.created_at')->orderByDesc('c.id')->simplePaginate(20);
        $locations = CompanyData::locations();

        return view('companies.favorites', compact('sites', 'locations'));
    }

    public function sitemap(): Response
    {
        abort_unless(config('portal.seo.index'), 404);
        $size = Cache::remember('companies.sitemap.count', 120, static fn (): int => CompanyData::publicQuery()->count());
        if ($size > 2000) {
            $maps = array_map(static fn (int $page): string => route('companies.sitemap.page', $page), range(1, (int) min(500, ceil($size / 2000))));

            return response()->view('market.sitemap-index', ['maps' => $maps, 'includeListingBase' => false],
                headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
        }

        return $this->sitemapPage(1);
    }

    public function sitemapPage(int $page): Response
    {
        abort_unless(config('portal.seo.index') && $page >= 1 && $page <= 500, 404);
        $urls = CompanyData::publicQuery()->select('c.public_id', 'c.slug')
            ->orderBy('c.id')->forPage($page, 2000)->get()->map(static fn ($site) => CompanyData::url($site))->all();
        abort_if($urls === [] && $page > 1, 404);
        if ($page === 1 && $urls !== []) {
            array_unshift($urls, route('companies.index'));
            foreach (['category' => 'categories', 'location' => 'locations'] as $type => $table) {
                $active = CompanyData::publicQuery()->select('c.'.$type.'_id')->distinct();
                $slugs = DB::table($table)->where('is_active', true)->where('seo_indexable', true)->whereIn('id', $active)->limit(700)->pluck('slug');
                foreach ($slugs as $slug) {
                    $urls[] = route('companies.'.$type, $slug);
                }
            }
        }

        return response()->view('market.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function fromSlug(string $slug): stdClass
    {
        return CompanyData::published(substr($slug, -26));
    }

    /** @return array<string,mixed> */
    private function content(stdClass $site): array
    {
        return Cache::remember('company.content:'.$site->id.':'.$site->published_version, 90, static function () use ($site): array {
            $entries = DB::table('company_entries')->where('company_id', $site->id)->whereNotNull('public_data')
                ->orderBy('public_position')->orderBy('id')->get()->groupBy('kind');
            $assets = DB::table('company_assets')->where('company_id', $site->id)->whereNull('review_id')->whereNotNull('published_at')
                ->orderByRaw("public_label='main' DESC")->orderBy('public_position')->orderBy('id')->get(['kind', 'entry_id', 'public_id', 'public_label']);
            $logo = $assets->firstWhere('kind', 'logo');
            $cover = $assets->firstWhere('kind', 'cover');
            $gallery = $assets->where('kind', 'gallery');
            $entryPhotos = $assets->whereNotNull('entry_id')->groupBy('entry_id');
            $data = CompanyData::decode($site->public_data);

            return compact('entries', 'logo', 'cover', 'gallery', 'entryPhotos', 'data');
        });
    }
}
