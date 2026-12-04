<?php

namespace App\Modules\Listings;

use App\Modules\Monetization\PromotionAnalytics;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ListingInteractions
{
    public function __construct(private ListingAnalytics $analytics) {}

    public function favorite(Request $request, string $publicId): RedirectResponse
    {
        $listing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail();
        $user = $request->user();
        if ($user instanceof User) {
            if (DB::table('listing_favorites')->insertOrIgnore(['listing_id' => $listing->id, 'user_id' => $user->id, 'created_at' => now()]) === 1) {
                $this->analytics->record($request, $listing, 'favorites');
                PromotionAnalytics::attribute($request, 'favorites', listing: $listing->id);
            }
        } else {
            $saved = $request->session()->get('listings.favorites', []);
            if (! in_array($listing->id, $saved, true)) {
                $request->session()->put('listings.favorites', array_slice([$listing->id, ...$saved], 0, 50));
                $this->analytics->record($request, $listing, 'favorites');
                PromotionAnalytics::attribute($request, 'favorites', listing: $listing->id);
            }
        }

        return back()->with('notice', 'Zapisano ogłoszenie w ulubionych.');
    }

    public function removeFavorite(Request $request, Listing $listing): RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof User) {
            DB::table('listing_favorites')->where(['listing_id' => $listing->id, 'user_id' => $user->id])->delete();
        } else {
            $request->session()->put('listings.favorites', array_values(array_diff($request->session()->get('listings.favorites', []), [$listing->id])));
        }

        return back()->with('notice', 'Usunięto ogłoszenie z ulubionych.');
    }

    public function favorites(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(['active', 'ended'])], 'sort' => ['nullable', Rule::in(['new', 'old', 'price'])]]);
        $user = $request->user();
        $query = Listing::query()->with(['category:id,name,slug', 'location:id,name,slug', 'coverImage']);
        if ($user instanceof User) {
            $query->join('listing_favorites as saved', 'saved.listing_id', '=', 'listings.id')->where('saved.user_id', $user->id)
                ->select('listings.*')->addSelect('saved.created_at as favorite_since');
        } else {
            $query->whereIn('listings.id', $request->session()->get('listings.favorites', []));
        }
        $available = Listing::publicCatalog(unlisted: true)->select('listings.id')->withoutEagerLoads();
        if (($data['status'] ?? '') === 'active') {
            $query->whereIn('listings.id', $available);
        } elseif (($data['status'] ?? '') === 'ended') {
            $query->whereNotIn('listings.id', $available);
        }
        if (($data['sort'] ?? '') === 'price') {
            $query->orderBy('listings.price_grosze');
        }
        $direction = ($data['sort'] ?? '') === 'old' ? 'asc' : 'desc';
        if ($user instanceof User) {
            $query->orderBy('favorite_since', $direction);
        }
        $items = $query->orderBy('listings.id', $direction)->simplePaginate(18)->withQueryString();
        $active = Listing::publicCatalog(unlisted: true)->whereIn('listings.id', $items->getCollection()->pluck('id'))->pluck('id')->all();
        $total = $user instanceof User ? DB::table('listing_favorites')->where('user_id', $user->id)->count() : count($request->session()->get('listings.favorites', []));

        return view('listing.favorites', compact('items', 'active', 'total', 'data'));
    }

    public static function mergeGuest(Request $request, User $user): void
    {
        $ids = $request->session()->pull('listings.favorites', []);
        if (! is_array($ids) || $ids === []) {
            return;
        }
        $legal = Listing::publicCatalog(unlisted: true)->whereIn('id', array_slice($ids, 0, 50))->pluck('id');
        if ($legal->isNotEmpty()) {
            DB::table('listing_favorites')->insertOrIgnore($legal->map(fn (int $id): array => ['listing_id' => $id, 'user_id' => $user->id, 'created_at' => now()])->all());
        }
    }

    public function reveal(Request $request, string $publicId): View
    {
        $listing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail();
        abort_unless($listing->phone_cipher !== null, 404);
        $request->session()->put('listing.reveal', ['id' => $listing->id, 'until' => now()->addMinutes(10)->timestamp]);
        $this->analytics->record($request, $listing, 'reveals');
        PromotionAnalytics::attribute($request, 'contacts', listing: $listing->id);

        return view('listing.contact', ['listing' => $listing, 'phone' => $listing->phone()]);
    }

    public function engagement(Request $request, string $publicId, string $event): Response
    {
        $listing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail();
        if ($event === 'calls') {
            $reveal = $request->session()->get('listing.reveal');
            abort_unless($request->user() && $listing->phone_cipher && is_array($reveal)
                && $reveal['id'] === $listing->id && $reveal['until'] >= now()->timestamp, 403);
        }
        $this->analytics->record($request, $listing, $event);

        return response()->noContent();
    }
}
