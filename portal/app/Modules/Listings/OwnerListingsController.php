<?php

namespace App\Modules\Listings;

use App\Modules\Finance\Finance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class OwnerListingsController
{
    public const TABS = [
        'all' => 'Wszystkie', 'active' => 'Aktywne', 'awaiting_moderation' => 'W moderacji', 'awaiting_payment' => 'Oczekujące na płatność',
        'draft' => 'Szkice', 'needs_changes' => 'Do poprawy', 'expired' => 'Wygasłe', 'completed' => 'Zakończone', 'archived' => 'Archiwum',
    ];

    public function __construct(private ListingLifecycle $lifecycle, private ListingAnalytics $analytics, private ListingDrafts $drafts) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['tab' => ['nullable', Rule::in(array_keys(self::TABS))], 'q' => ['nullable', 'string', 'max:80'],
            'sort' => ['nullable', Rule::in(['new', 'old', 'price'])], 'page' => ['nullable', 'integer', 'min:1', 'max:1000']]);
        $owner = $request->user()->id;
        $query = Listing::query()->where('owner_id', $owner)->where('status', '<>', 'deleted')->with(['category:id,name,slug', 'coverImage']);
        $tab = $filters['tab'] ?? 'all';
        if ($tab === 'active') {
            $query->whereIn('status', Listing::ACTIVE)->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        } elseif ($tab !== 'all') {
            $query->where('status', $tab);
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($query) => $query->where('title', 'like', $term)->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.title')) LIKE ?", [$term]));
        }
        if (($filters['sort'] ?? 'new') === 'price') {
            $query->orderBy('price_grosze');
        }
        $items = $query->orderBy('id', ($filters['sort'] ?? null) === 'old' ? 'asc' : 'desc')->simplePaginate(18)->withQueryString();
        $ids = $items->getCollection()->pluck('id')->all();
        $favorites = DB::table('listing_favorites')->whereIn('listing_id', $ids)->groupBy('listing_id')->selectRaw('listing_id, COUNT(*) AS aggregate')
            ->pluck('aggregate', 'listing_id');

        $credits = DB::table('mon_credits')->where('authority_id', $owner)->whereIn('kind', ['photos', 'listing_promo'])
            ->whereNull('revoked_at')->where('remaining', '>', 0)->where('starts_at', '<=', now())->where('expires_at', '>', now())
            ->get(['kind', 'company_id'])->groupBy('kind');
        $promoSkus = Finance::seller(Finance::mode()) ? DB::table('finance_products')->where('state', 'active')
            ->whereIn('sku', ['listing-bump-1d', 'listing-highlight-7d'])->pluck('sku')->all() : [];

        return view('listing.mine', ['items' => $items, 'tab' => $tab, 'filters' => $filters, 'totals' => $this->analytics->totals($ids), 'favorites' => $favorites, 'credits' => $credits, 'promoSkus' => $promoSkus]);
    }

    public function statistics(Request $request, Listing $listing): View
    {
        ListingWizardController::owner($request, $listing, false);
        $rows = DB::table('listing_daily_stats')->where('listing_id', $listing->id)->where('day', '>=', now()->subDays(29)->toDateString())
            ->orderBy('day')->get()->keyBy('day');
        $peak = max(1, (int) $rows->max('views'));

        return view('listing.statistics', ['listing' => $listing, 'rows' => $rows, 'peak' => $peak, 'total' => $this->analytics->totals([$listing->id])[$listing->id] ?? null]);
    }

    public function action(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('manage', $listing);
        $key = $request->validate(['action' => ['required', Rule::in(array_keys(ListingLifecycle::OWNER_ACTIONS))]])['action'];
        $item = $this->lifecycle->ownerAction($listing, $request->user(), $key);

        return to_route('listings.mine')->with('notice', 'Status ogłoszenia · '.Listing::STATUSES[$item->status]);
    }

    public function copy(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('manage', $listing);
        abort_if($listing->status === 'deleted', 404);
        $key = $request->validate(['key' => ['required', 'ulid']])['key'];
        $data = $listing->working();
        unset($data['phone_cipher'], $data['variant']);
        $copy = $this->drafts->create($request->user(), $data, $key, min(4, $this->drafts->progress($listing)));

        return to_route('listings.wizard', [$copy->public_id, 2])->with('notice', 'Skopiowano dane do szkicu. Dodaj zdjęcia i sprawdź kontakt przed wysłaniem.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['listing_ids' => ['required', 'array', 'min:1', 'max:20'], 'listing_ids.*' => ['required', 'ulid', 'distinct'],
            'action' => ['required', Rule::in(['archive', 'pause', 'complete'])], 'confirm' => ['accepted']]);
        $owner = $request->user();
        $listings = Listing::query()->where('owner_id', $owner->id)->whereIn('public_id', $data['listing_ids'])->orderBy('id')->get();
        abort_unless($listings->count() === count($data['listing_ids']), 403);

        DB::transaction(function () use ($listings, $owner, $data): void {
            foreach ($listings as $listing) {
                $this->lifecycle->ownerAction($listing, $owner, $data['action']);
            }
        }, 3);

        return back()->with('notice', 'Zakończono działanie na wybranych ogłoszeniach.');
    }

    public static function copyKey(): string
    {
        return (string) Str::ulid();
    }
}
