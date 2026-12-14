<?php

namespace App\Modules\Listings;

use App\Modules\Monetization\PromotionAnalytics;
use App\Modules\ServiceRequests\RequestData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ListingController
{
    public function __invoke(Request $request, ListingAnalytics $analytics, CategoryRules $rules, string $publicId, ?string $slug = null): View|RedirectResponse|Response
    {
        $listing = Listing::publicCatalog(unlisted: true)
            ->with(['owner:id,public_id,name,email_verified_at,account_type', 'owner.profile:user_id,is_public', 'company:user_id,name,verification_status', 'images'])
            ->where('public_id', $publicId)->first();
        if (! $listing) {
            $retired = Listing::query()->where('public_id', $publicId)->where('visibility', 'public')->whereNotNull('published_at')
                ->where(fn ($query) => $query->whereIn('status', ['expired', 'completed', 'deleted'])
                    ->orWhere(fn ($query) => $query->whereIn('status', Listing::ACTIVE)->where('expires_at', '<=', now())))->exists();
            abort_unless($retired, 404);

            return response()->view('listing.gone', [], 410);
        }
        if ($slug !== $listing->slug) {
            return redirect()->to($listing->url(), 301);
        }
        if ($request->isMethod('GET')) {
            $recent = $request->session()->get('listings.recent', []);
            $recent = array_slice(array_values(array_unique([$listing->id, ...$recent])), 0, 12);
            $request->session()->put('listings.recent', $recent);
            $analytics->record($request, $listing, 'views');
            PromotionAnalytics::attribute($request, 'views', listing: $listing->id);
        }
        $user = $request->user();
        $favorite = $user ? DB::table('listing_favorites')->where(['user_id' => $user->id, 'listing_id' => $listing->id])->exists()
            : in_array($listing->id, $request->session()->get('listings.favorites', []), true);
        $related = Listing::publicCatalog()->forceIndex('listings_catalog_category')->where('category_id', $listing->category_id)->whereKeyNot($listing->id)
            ->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
        $more = Listing::publicCatalog()
            ->when($listing->guest_owner_id === null, fn ($query) => $query->forceIndex('listings_catalog_owner')->where('owner_id', $listing->owner_id),
                fn ($query) => $query->where('guest_owner_id', $listing->guest_owner_id))
            ->whereNotIn('id', [$listing->id, ...$related->pluck('id')->all()])->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
        $meta = Str::limit(preg_replace('/\s+/u', ' ', strip_tags($listing->description)) ?? $listing->description, 156);
        $breadcrumb = [
            '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Strona główna', 'item' => rtrim(route('home'), '/').'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $listing->category?->name, 'item' => route('search', ['kategoria' => $listing->category?->slug])],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $listing->title, 'item' => $listing->url()],
            ],
        ];

        return view('market.listing', ['listing' => $listing, 'favorite' => $favorite, 'related' => $related,
            'more' => $more, 'definitions' => $rules->definitions($listing->category_id, historical: true), 'meta' => $meta, 'structured' => $breadcrumb]);
    }

    public function sitemap(): Response
    {
        $urls = [];
        if (config('portal.seo.index')) {
            $urls = [rtrim(route('home'), '/').'/', route('categories')];
            $size = Listing::publicCatalog()->count();
            if ($size > 1000) {
                $maps = [route('catalog.sitemap'), route('companies.sitemap'), route('jobs.sitemap'), ...array_map(fn (int $page): string => route('listing.sitemap', $page), range(1, (int) ceil($size / 1000)))];

                return response()->view('market.sitemap-index', compact('maps', 'urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
            }
            if (RequestData::publicQuery()->where('j.state', 'active')->exists()) {
                $urls[] = route('jobs.index').'/';
            }
            $urls = [...$urls, ...$this->listingUrls(1)];
        }

        return response()->view('market.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function sitemapPage(int $page): Response
    {
        abort_unless(config('portal.seo.index') && $page >= 1 && $page <= 500, 404);
        $urls = $this->listingUrls($page);
        abort_if($urls === [], 404);

        return response()->view('market.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @return list<string> */
    private function listingUrls(int $page): array
    {
        return Listing::publicCatalog()->withoutEagerLoads()->orderBy('id')->forPage($page, 1000)->get(['public_id', 'slug'])
            ->map(static fn (Listing $listing): string => $listing->url())->all();
    }
}
