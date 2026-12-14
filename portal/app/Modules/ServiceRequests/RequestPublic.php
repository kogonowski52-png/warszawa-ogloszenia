<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Core\InstallationProfile;
use App\Modules\Search\MapSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RequestPublic
{
    public function __construct(private RequestCatalog $catalog, private RequestForms $forms, private CatalogTree $tree, private RequestCases $cases) {}

    public function index(Request $request): View
    {
        return $this->directory($request, null, null);
    }

    public function landing(Request $request, string $landing, ?string $location = null): View|RedirectResponse
    {
        $slug = ['remonty' => 'uslugi-remontowe', 'ogrodzenia' => 'montaz-ogrodzen'][$landing] ?? $landing;
        $category = $this->tree->find('category', $slug);
        if ($category && ! $this->forms->categories()->has($category->id)) {
            $category = null;
        }
        $place = $this->tree->find('location', $location ?? ($category === null ? $landing : null));
        abort_if(($category === null && $place === null) || ($location !== null && ($category === null || $place === null)), 404);
        $parts = self::parts($category, $place);
        $requested = $location === null ? ['landing' => $landing] : ['landing' => $landing, 'location' => $location];
        if ($parts !== $requested) {
            return redirect()->route('jobs.landing', $parts + $request->query(), 301);
        }

        return $this->directory($request, $category, $place);
    }

    /** @return array<string,string> */
    private static function parts(?stdClass $category, ?stdClass $place): array
    {
        return $category === null ? ['landing' => $place->slug] : ['landing' => $category->slug] + ($place ? ['location' => $place->slug] : []);
    }

    private function directory(Request $request, ?stdClass $category, ?stdClass $place): View
    {
        $rows = $this->catalog->query($request, $category, $place)->simplePaginate(18)->withQueryString();
        $categories = $this->forms->categories();
        $groups = $this->forms->groups()->where('slug', '<>', 'uslugi')->take(6);
        $places = $this->tree->places();
        $radii = $this->tree->radii();
        $canonical = $category || $place ? route('jobs.landing', self::parts($category, $place)) : route('jobs.index').'/';
        $title = $category || $place ? implode(' · ', array_filter([$category?->name, $place?->name])) : 'Giełda zleceń';
        $mode = $request->query('view', 'grid');
        $mapOptions = MapSettings::client();
        $origin = [(float) ($place->reference_latitude ?? InstallationProfile::current()->latitude), (float) ($place->reference_longitude ?? InstallationProfile::current()->longitude)];
        $mapUrl = route('jobs.map', array_filter(['category' => $category?->id, 'place' => $place?->id]) + $request->query());
        $noindex = $rows->isEmpty() || $request->query() !== [] || ($category && ! $category->seo_indexable) || ($place && ! $place->seo_indexable);

        return view('jobs.directory', compact('rows', 'categories', 'groups', 'places', 'radii', 'category', 'place', 'canonical',
            'title', 'mode', 'mapOptions', 'origin', 'mapUrl', 'noindex'));
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $job = RequestData::publicRow(substr($slug, -26));
        if ($job->slug.'-'.$job->public_id !== $slug) {
            return redirect()->to(RequestData::url($job), 301);
        }
        $data = RequestData::decode($job->public_data);
        $category = $this->tree->nodes('category')->get($job->category_id);
        $place = $this->tree->nodes('location')->get($job->location_id);
        $photos = DB::table('request_images')->where('request_id', $job->id)->whereNotNull('public_position')
            ->orderByRaw('public_id = ? DESC', [$job->public_cover])->orderBy('public_position')->get();
        $similar = (clone RequestCatalog::listing())->where('j.id', '<>', $job->id)->where('j.category_id', $job->category_id)
            ->where('j.state', 'active')->orderByDesc('j.published_at')->limit(3)->get();
        $businesses = collect();
        $saved = false;
        if ($actor = $request->user()) {
            $saved = DB::table('request_bookmarks')->where(['request_id' => $job->id, 'user_id' => $actor->id])->exists();
            $businesses = DB::table('company_sites')->where('owner_id', $actor->id)->where('state', 'published')->orderBy('name')->limit(10)->get(['public_id', 'name']);
        }

        return view('jobs.show', compact('job', 'data', 'category', 'place', 'photos', 'similar', 'businesses', 'saved'));
    }

    public function image(string $id, string $photo, string $size): BinaryFileResponse
    {
        return RequestImages::response(RequestData::publicRow($id), $photo, (int) $size, public: true);
    }

    public function map(Request $request): JsonResponse
    {
        abort_unless(config('search.maps.enabled'), 404);
        $bounds = $request->validate(['south' => 'required|numeric|between:50,55', 'north' => 'required|numeric|between:50,55|gt:south',
            'west' => 'required|numeric|between:17,25', 'east' => 'required|numeric|between:17,25|gt:west']);
        abort_if($bounds['north'] - $bounds['south'] > 1.8 || $bounds['east'] - $bounds['west'] > 2.8, 422, 'Przybliż mapę.');
        $rows = $this->catalog->query($request)->whereBetween('j.lat', [$bounds['south'], $bounds['north']])
            ->whereBetween('j.lng', [$bounds['west'], $bounds['east']])->limit(121)->get();
        $points = $rows->take(120)->map(static fn (stdClass $job) => ['lat' => (float) $job->lat, 'lon' => (float) $job->lng, 'count' => 1,
            'label' => $job->location_name, 'title' => $job->title, 'url' => RequestData::url($job)])->all();

        return response()->json(['count' => count($points), 'points' => $points, 'limited' => $rows->count() > 120]);
    }

    public function bookmark(Request $request, string $id): RedirectResponse
    {
        $job = RequestData::publicRow($id);
        $scope = ['request_id' => $job->id, 'user_id' => $request->user()->id];
        if ($request->boolean('saved')) {
            DB::table('request_bookmarks')->insertOrIgnore($scope + ['created_at' => now()]);
        } else {
            DB::table('request_bookmarks')->where($scope)->delete();
        }

        return back()->with('notice', 'Zaktualizowano zapisane zlecenia.');
    }

    public function report(Request $request, string $id): RedirectResponse
    {
        $values = $request->validate(['kind' => 'required|in:spam,duplicate,category,privacy,fraud', 'reason' => 'required|string|min:8|max:900']);
        DB::transaction(function () use ($request, $id, $values): void {
            $job = RequestData::row($id, lock: true);
            RequestData::publicRow($id);
            $this->cases->create($job, $request->user(), $values['kind'], $values['reason']);
        }, 3);

        return back()->with('notice', 'Zgłoszenie zostało przyjęte.');
    }

    public function sitemap(): Response
    {
        abort_unless(config('portal.seo.index'), 404);
        $count = Cache::remember('jobs.sitemap.count', 120, static fn (): int => RequestData::publicQuery()->where('j.state', 'active')->count());
        if ($count <= 2000) {
            return $this->sitemapPage(1);
        }
        $maps = array_map(static fn (int $page): string => route('jobs.sitemap.page', $page), range(1, (int) min(500, ceil($count / 2000))));

        return response()->view('market.sitemap-index', ['maps' => $maps, 'includeListingBase' => false], headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function sitemapPage(int $page): Response
    {
        abort_unless(config('portal.seo.index') && $page >= 1 && $page <= 500, 404);
        $base = RequestData::publicQuery()->where('j.state', 'active');
        $urls = (clone $base)->orderBy('j.id')->forPage($page, 2000)->get(['j.public_id', 'j.slug'])->map(RequestData::url(...))->all();
        abort_if($urls === [] && $page > 1, 404);
        if ($page === 1 && $urls !== []) {
            array_unshift($urls, route('jobs.index').'/');
            foreach (['category' => 'categories', 'location' => 'locations'] as $type => $table) {
                $active = (clone $base)->select("j.{$type}_id")->distinct();
                foreach (DB::table($table)->where('is_active', true)->where('seo_indexable', true)->whereIn('id', $active)->limit(700)->pluck('slug') as $slug) {
                    $urls[] = route('jobs.landing', $slug);
                }
            }
        }

        return response()->view('market.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
