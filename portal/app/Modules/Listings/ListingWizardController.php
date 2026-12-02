<?php

namespace App\Modules\Listings;

use App\Modules\Categories\Category;
use App\Modules\Locations\Location;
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

    public function start(Request $request): View
    {
        $categories = $this->categories();

        return view('listing.wizard', [
            'listing' => null, 'step' => 1, 'progress' => 1, 'data' => [], 'categories' => $categories,
            'allowedTypes' => $this->allowedTypes($request, $categories), 'key' => (string) Str::ulid(),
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
        Gate::authorize('manage', $listing);
        if (! in_array($listing->status, Listing::EDITABLE, true)) {
            return to_route('listings.mine')->with('notice', 'Ogłoszenie jest w trakcie decyzji. Sprawdź jego status.');
        }
        $progress = $this->drafts->progress($listing);
        if ($step > $progress) {
            return to_route('listings.wizard', [$listing->public_id, $progress]);
        }
        $data = $this->input->toForm($listing->working());
        $categories = $step === 1 ? $this->categories() : [];
        $policy = $this->rules->policy((int) $data['category_id'], $data['kind'], $request->user()->account_type);
        $definitions = $this->rules->definitions((int) $data['category_id']);

        return view('listing.wizard', [
            'listing' => $listing, 'step' => $step, 'progress' => $progress, 'data' => $data, 'categories' => $categories,
            'allowedTypes' => $step === 1 ? $this->allowedTypes($request, $categories) : [],
            'policy' => $policy, 'definitions' => $definitions, 'images' => in_array($step, [4, 7], true) ? $listing->images()->get() : [],
            'locations' => $step === 6 ? Cache::remember('listing-locations', 300, fn () => Location::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'kind'])) : [],
            'categoryLabel' => Category::query()->whereKey($data['category_id'])->value('name'),
            'locationLabel' => isset($data['location_id']) ? Location::query()->whereKey($data['location_id'])->value('name') : null,
            'companyAvailable' => $step === 6 && $request->user()->account_type === 'company' && $request->user()->company()->exists(),
            'quote' => $step >= 8 ? $this->publication->evaluate($listing, $request->user()) : null,
        ]);
    }

    public function save(SaveListingStep $request, Listing $listing, int $step): JsonResponse|RedirectResponse
    {
        $checked = $request->validated();
        $current = $this->drafts->save($listing, $request->user(), $step, (int) $checked['version'], $checked);
        $next = route('listings.wizard', [$current->public_id, $step + 1]);

        return $request->expectsJson() ? response()->json(['version' => $current->edit_version, 'next' => $next])
            : redirect()->to($next)->with('notice', 'Zapisano szkic.');
    }

    public function submit(Request $request, Listing $listing, ListingLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('manage', $listing);
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        $current = $lifecycle->submit($listing, $request->user(), (int) $version);

        return to_route('listings.mine')->with('notice', 'Status ogłoszenia · '.Listing::STATUSES[$current->status]);
    }

    /** @return Collection<int, Category> */
    private function categories(): Collection
    {
        return Cache::remember('listing-wizard-categories', 300, fn () => Category::query()->where('is_active', true)
            ->with('parent:id,name')->orderBy('name')->limit(350)->get(['id', 'name', 'parent_id']));
    }

    /** @param iterable<Category> $categories
     * @return array<int, list<string>>
     */
    private function allowedTypes(Request $request, iterable $categories): array
    {
        $types = [];
        foreach ($categories as $category) {
            $types[$category->id] = $this->rules->policy($category->id, 'other', $request->user()->account_type)['allowed'];
        }

        return $types;
    }
}
