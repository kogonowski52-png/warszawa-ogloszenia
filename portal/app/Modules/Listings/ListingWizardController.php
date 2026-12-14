<?php

namespace App\Modules\Listings;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Categories\Category;
use App\Modules\Locations\Location;
use App\Modules\GuestPublications\GuestListings;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class ListingWizardController
{
    public function __construct(private ListingDrafts $drafts, private ListingInput $input, private CategoryRules $rules, private PublicationRules $publication) {}

    public function start(Request $request): View|RedirectResponse
    {
        $owner = $request->user();
        $guest = $owner === null;
        if ($guest && ! GuestSettings::get()['listings']) {
            return redirect()->guest(route('login'));
        }
        if ($owner && ! $owner->email_verified_at) {
            $request->session()->put('url.intended', $request->fullUrl());

            return to_route('email.notice');
        }
        $key = (string) Str::ulid();
        if ($guest) {
            $request->session()->put('guest_listing_key', $key);
        }
        $categories = $this->categories($guest);

        return view('listing.wizard', [
            'listing' => null, 'step' => 1, 'progress' => 1, 'data' => [], 'categories' => $categories,
            'allowedTypes' => $this->allowedTypes($owner?->account_type ?? 'private', $categories), 'key' => $key, 'guestPublication' => $guest,
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $key = $request->validate(['key' => ['required', 'ulid']])['key'];
        $owner = $request->user();
        $data = $this->input->validate(1, $request->all(), [], $owner);
        $listing = $this->drafts->create($owner, $data, $key);

        return to_route('listings.wizard', [$listing->public_id, 2]);
    }

    public function edit(Request $request, Listing $listing, int $step = 1): View|RedirectResponse
    {
        $owner = self::owner($request, $listing);
        $guest = $owner instanceof GuestOwner;
        if (! in_array($listing->status, Listing::EDITABLE, true)) {
            return ($guest ? to_route('guest.listing.panel', $listing->public_id) : to_route('listings.mine'))->with('notice', 'Ogłoszenie jest w trakcie decyzji. Sprawdź jego status.');
        }
        $progress = $this->drafts->progress($listing);
        if ($step > $progress) {
            return to_route($guest ? 'guest.listing.wizard' : 'listings.wizard', [$listing->public_id, $progress]);
        }
        $data = $this->input->toForm($listing->working());
        $categories = $step === 1 ? $this->categories($guest) : [];
        $policy = $this->rules->forListing($listing, $owner);
        $definitions = $this->rules->definitions((int) $data['category_id']);

        return view('listing.wizard', [
            'listing' => $listing, 'step' => $step, 'progress' => $progress, 'data' => $data, 'categories' => $categories,
            'allowedTypes' => $step === 1 ? $this->allowedTypes(GuestOwner::accountType($owner), $categories) : [],
            'policy' => $policy, 'definitions' => $definitions, 'images' => in_array($step, [4, 7], true) ? $listing->images()->get() : [],
            'locations' => $step === 6 ? app(CatalogTree::class)->places() : [],
            'categoryLabel' => Category::query()->whereKey($data['category_id'])->value('name'),
            'locationLabel' => isset($data['location_id']) ? Location::query()->whereKey($data['location_id'])->value('name') : null,
            'companyAvailable' => $step === 6 && $owner instanceof User && $owner->account_type === 'company' && $owner->company()->exists(),
            'quote' => $step >= 8 ? $this->publication->evaluate($listing, $owner) : null,
            'guestPublication' => $guest,
        ]);
    }

    public function save(SaveListingStep $request, Listing $listing, int $step): JsonResponse|RedirectResponse
    {
        $checked = $request->validated();
        $owner = self::owner($request, $listing);
        $current = $this->drafts->save($listing, $owner, $step, (int) $checked['version'], $checked);
        $next = route($owner instanceof GuestOwner ? 'guest.listing.wizard' : 'listings.wizard', [$current->public_id, $step + 1]);

        return $request->expectsJson() ? response()->json(['version' => $current->edit_version, 'next' => $next])
            : redirect()->to($next)->with('notice', 'Zapisano szkic.');
    }

    public function submit(Request $request, Listing $listing, ListingLifecycle $lifecycle): RedirectResponse
    {
        $owner = self::owner($request, $listing, false);
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        $current = $lifecycle->submit($listing, $owner, (int) $version);

        return ($owner instanceof GuestOwner ? to_route('guest.listing.panel', $listing->public_id) : to_route('listings.mine'))->with('notice', 'Status ogłoszenia · '.Listing::STATUSES[$current->status]);
    }

    public static function owner(Request $request, Listing $listing, bool $allowDraft = true): User|GuestOwner
    {
        if ($request->routeIs('guest.listing.*')) {
            return GuestListings::actor($request, $listing, $allowDraft);
        }
        Gate::authorize('manage', $listing);

        return $request->user();
    }

    /** @return Collection<int, Category> */
    private function categories(bool $guest): Collection
    {
        $categories = Cache::remember('listing-wizard-categories', 300, fn () => Category::query()->where('is_active', true)
            ->with('parent:id,name')->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'parent_id']));
        $allowed = $guest ? GuestSettings::get()['categories'] : [];

        return $allowed === [] ? $categories : $categories->whereIn('id', $allowed);
    }

    /** @param iterable<Category> $categories
     * @return array<int, list<string>>
     */
    private function allowedTypes(string $accountType, iterable $categories): array
    {
        $ids = [];
        foreach ($categories as $category) {
            $ids[] = $category->id;
        }

        return $this->rules->allowedTypes($ids, $accountType);
    }
}
