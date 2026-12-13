<?php

namespace App\Modules\Catalog;

use App\Modules\Core\InstallationProfile;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\Search\SearchController;
use App\Modules\Search\SearchCriteria;
use App\Modules\Search\SearchHistory;
use App\Modules\Search\SearchQuery;
use App\Modules\Users\ProfileImages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CatalogLanding
{
    public function __construct(private CatalogTree $tree, private SearchQuery $search, private SearchController $controller) {}

    public function category(Request $request, string $slug): View|RedirectResponse
    {
        return $this->render($request, $slug, null);
    }

    public function location(Request $request, string $slug): View|RedirectResponse
    {
        return $this->render($request, null, $slug);
    }

    public function combination(Request $request, string $category, string $location): View|RedirectResponse
    {
        return $this->render($request, $category, $location);
    }

    public function places(): View
    {
        $places = $this->tree->places()->groupBy(static fn ($node) => $node->kind === 'district' ? 'Dzielnice '.InstallationProfile::current()->cityGenitive : ($node->kind === 'area' ? 'Obszary '.InstallationProfile::current()->cityGenitive : 'Miasta i miejscowości'));

        return view('search.places', ['places' => $places]);
    }

    private function render(Request $request, ?string $categorySlug, ?string $locationSlug): View|RedirectResponse
    {
        $category = $this->tree->find('category', $categorySlug);
        $location = $this->tree->find('location', $locationSlug);
        abort_if(($categorySlug && ! $category) || ($locationSlug && ! $location), 404);
        $canonical = self::url($category, $location);
        if (($category && $categorySlug !== $category->slug) || ($location && $locationSlug !== $location->slug)) {
            return redirect()->to($canonical, 301);
        }
        if ($category) {
            app(SearchHistory::class)->category($request, $category->slug, $category->name);
        }
        $criteria = SearchCriteria::parse(array_filter(['kategoria' => $category?->slug, 'lokalizacja' => $location?->slug]));
        $query = $this->search->matching($criteria);
        $latest = (clone $query)->orderByDesc('listings.published_at')->orderByDesc('listings.id')->limit(8)->get();
        $sections = $category?->landing_sections ? json_decode($category->landing_sections, true, flags: JSON_THROW_ON_ERROR) : [];
        $popular = ($sections['popular'] ?? true) ? (clone $query)->where('listings.popularity', '>', 0)
            ->whereNotIn('listings.id', $latest->pluck('id'))->orderByDesc('listings.popularity')->limit(4)->get() : collect();
        $children = $category ? $this->tree->nodes('category')->where('is_active', true)->where('parent_id', $category->id)->take(16) :
            $this->tree->nodes('location')->where('is_active', true)->where('parent_id', $location->id)->take(20);
        $relatedCategories = $category ? DB::table('category_connections')->join('categories', 'categories.id', '=', 'related_id')
            ->where('category_id', $category->id)->where('categories.is_active', true)->orderBy('categories.sort_order')->limit(12)
            ->get(['categories.slug', 'categories.name']) : $this->popularCategories($location);
        $places = $this->tree->places()->take(12);
        $title = $category && $location ? $category->name.' · '.$location->name : ($category->seo_title ?? $location->seo_title ?? $category->name ?? $location->name);
        $description = $category->seo_description ?? $location->seo_description ?? 'Aktualne ogłoszenia i lokalne oferty. '.$title.'.';
        $indexable = $latest->isNotEmpty() && ! ($category && $location)
            && ($category->seo_indexable ?? true) && ($location->seo_indexable ?? true);
        $path = $category ? $this->tree->path('category', $category->id) : $this->tree->path('location', $location->id);

        $surfaces = $category ? ($location ? ['category', 'location'] : ['category']) : ['location'];
        $sponsored = $latest->isEmpty() ? collect() : PromotionInventory::select((clone $query)->where('listings.status', 'published'),
            'listings', $surfaces, $category ? $this->tree->descendants('category', $category->id) : [],
            $location ? $this->tree->descendants('location', $location->id) : []);
        $highlighted = PromotionInventory::highlights($latest->pluck('id')->concat($popular->pluck('id')));

        return view('search.landing', $this->controller->viewData($criteria) + compact('canonical', 'title', 'description', 'indexable',
            'category', 'location', 'latest', 'popular', 'sections', 'children', 'relatedCategories', 'places', 'path', 'sponsored', 'highlighted'));
    }

    private function popularCategories(stdClass $location): Collection
    {
        return Listing::publicCatalog()->withoutEagerLoads()->whereIn('location_id', $this->tree->descendants('location', $location->id))
            ->join('categories as result_category', 'result_category.id', '=', 'listings.category_id')
            ->selectRaw('result_category.slug, result_category.name, COUNT(*) AS quantity')
            ->groupBy('result_category.slug', 'result_category.name')->orderByDesc('quantity')->limit(8)->get();
    }

    public static function url(?stdClass $category, ?stdClass $location): string
    {
        return match (true) {
            $category && $location => route('catalog.combination', [$category->slug, $location->slug]),
            $category !== null => route('catalog.category', $category->slug),
            default => route('catalog.location', $location->slug),
        };
    }

    public function image(string $slug, ProfileImages $images): BinaryFileResponse
    {
        $category = $this->tree->find('category', $slug);
        abort_unless($category && $category->image_key, 404);

        return $images->display($category->image_key);
    }

    public function sitemap(): Response
    {
        abort_unless(config('portal.seo.index'), 404);
        $urls = [route('catalog.locations')];
        foreach (['category' => 'categories', 'location' => 'locations'] as $surface => $table) {
            $keys = Listing::publicCatalog()->withoutEagerLoads()->reorder()
                ->select('listings.'.$surface.'_id')->distinct();
            // The navigation remains available for empty pages. The XML indexes populated pages only.
            $nodes = DB::table($table)->where('is_active', true)->where('seo_indexable', true)->whereIn('id', $keys)->limit(1000)->pluck('slug');
            foreach ($nodes as $slug) {
                $urls[] = route('catalog.'.$surface, $slug);
            }
        }

        return response()->view('market.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
