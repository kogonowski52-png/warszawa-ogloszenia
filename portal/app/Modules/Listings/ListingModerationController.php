<?php

namespace App\Modules\Listings;

use App\Modules\Administration\AdminAudit;
use App\Modules\Categories\Category;
use App\Modules\Identity\AccountAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ListingModerationController
{
    public const BULK_ACTIONS = ['suspend' => 'Wstrzymaj', 'approve' => 'Zatwierdź moderację', 'reject' => 'Odrzuć',
        'changes' => 'Zwróć do poprawy', 'archive' => 'Archiwizuj zakończone oferty'];

    public function __construct(private ListingLifecycle $lifecycle, private CategoryRules $rules) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $items = $this->query($filters)->with(['owner:id,public_id,name', 'category:id,name,slug', 'coverImage'])->simplePaginate(25)->withQueryString();
        $counts = DB::table('listings')->whereIn('status', ['published', 'awaiting_moderation', 'needs_changes', 'rejected', 'expired', 'paused'])
            ->groupBy('status')->selectRaw('status, COUNT(*) AS aggregate')->pluck('aggregate', 'status');
        $categories = Category::query()->orderBy('name')->limit(350)->get(['id', 'name']);

        $destinations = $request->user()->can('listings.control')
            ? Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']) : collect();

        return view('admin.listings.index', compact('items', 'counts', 'filters', 'categories', 'destinations'));
    }

    public function show(Listing $listing): View
    {
        $listing->load(['owner:id,public_id,name,status,created_at', 'category:id,name,slug', 'images']);
        $revisions = DB::table('listing_revisions')->where('listing_id', $listing->id)->orderByDesc('revision')->limit(2)->get()
            ->map(static fn ($row): array => json_decode($row->snapshot, true, flags: JSON_THROW_ON_ERROR));
        $history = DB::table('listing_events')->where('listing_id', $listing->id)->orderByDesc('id')->simplePaginate(15);
        $priorImages = $revisions->get(1)['image_ids'] ?? [];
        $previousPhotos = ListingImage::query()->where('listing_id', $listing->id)->whereIn('id', $priorImages)->limit(30)->get();
        $ownerHistory = DB::table('listings')
            ->where($listing->owner_id === null ? ['guest_owner_id' => $listing->guest_owner_id] : ['owner_id' => $listing->owner_id])
            ->groupBy('status')->selectRaw('status, COUNT(*) AS aggregate')->pluck('aggregate', 'status');

        $control = auth()->user()?->can('listings.control') && $listing->published_at !== null
            ? ['state' => PaidListingControl::state($listing->id), 'version' => PaidListingControl::version($listing),
                'cycle' => PaidListingControl::cycle($listing),
                'promotions' => DB::table('mon_promotions')->where('listing_id', $listing->id)
                    ->latest('id')->limit(8)->get(['variant', 'state', 'starts_at', 'ends_at'])]
            : null;

        return view('admin.listings.show', ['control' => $control, 'listing' => $listing, 'data' => $listing->working(), 'previous' => $revisions->get(1),
            'history' => $history, 'previousPhotos' => $previousPhotos, 'ownerHistory' => $ownerHistory]);
    }

    public function decision(Request $request, Listing $listing): RedirectResponse
    {
        $fields = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject', 'changes', 'suspend'])],
            'reason' => ['required', 'string', 'min:8', 'max:500'], 'note' => ['nullable', 'string', 'max:500'], 'confirm' => ['accepted']]);
        $this->lifecycle->review($listing, $request->user(), $fields['decision'], $fields['reason'], $fields['note'] ?? null);

        return to_route('admin.listings.show', $listing->public_id)->with('notice', 'Zapisano decyzję moderacji.');
    }

    public function bulkPreview(Request $request): View
    {
        $data = $request->validate(['listing_ids' => ['required', 'array', 'min:1', 'max:20'], 'listing_ids.*' => ['required', 'ulid', 'distinct'],
            'reason' => ['required', 'string', 'min:8', 'max:500'], 'action' => ['required', Rule::in(array_keys(self::BULK_ACTIONS))]]);
        /** @var User $actor */
        $actor = $request->user();
        $items = Listing::query()->whereIn('public_id', $data['listing_ids'])->orderBy('owner_id')->orderBy('id')->get();
        abort_unless($items->count() === count($data['listing_ids']), 404);
        $snapshots = [];
        foreach ($items as $item) {
            abort_if($item->owner_id === $actor->id, 403);
            if (! ListingLifecycle::canReviewStatus($data['action'], $item->status)) {
                throw ValidationException::withMessages(['listing_ids' => 'Usuń ogłoszenia, których stan nie pasuje do decyzji.']);
            }
            $snapshots[$item->public_id] = ListingLifecycle::reviewVersion($item);
        }
        $approval = Crypt::encryptString(json_encode([
            'actor' => $actor->id, 'auth' => $actor->auth_version, 'expires' => now()->addMinutes(10)->timestamp,
            'action' => $data['action'], 'reason' => $data['reason'], 'items' => $snapshots,
        ], JSON_THROW_ON_ERROR));

        return view('admin.listings.preview-bulk', compact('items', 'data', 'approval'));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['approval' => 'required|string|max:14000', 'confirm' => 'accepted']);
        try {
            $change = json_decode(Crypt::decryptString($data['approval']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            abort(422, 'Ponownie otwórz podgląd operacji.');
        }
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(($change['actor'] ?? null) === $actor->id && ($change['auth'] ?? null) === $actor->auth_version
            && ($change['expires'] ?? 0) >= now()->timestamp && isset(self::BULK_ACTIONS[$change['action'] ?? ''])
            && is_array($change['items'] ?? null) && count($change['items']) >= 1 && count($change['items']) <= 20, 422);
        $items = Listing::query()->whereIn('public_id', array_keys($change['items']))->orderBy('owner_id')->orderBy('id')->get();
        abort_unless($items->count() === count($change['items']), 404);
        DB::transaction(function () use ($items, $actor, $change): void {
            foreach ($items as $item) {
                $this->lifecycle->review($item, $actor, $change['action'], $change['reason'], null, $change['items'][$item->public_id]);
            }
            AdminAudit::record($actor, 'listing.bulk.'.$change['action'], 'listing', 'batch', ['count' => $items->count()], $change['reason']);
        }, 3);

        return to_route('admin.listings.index')->with('notice', 'Zapisano operację dla '.$items->count().' ogłoszeń.');
    }

    public function policyForm(Request $request): View
    {
        $categories = Category::query()->orderBy('name')->limit(350)->get(['id', 'name']);
        $selection = (int) $request->integer('category', $categories->first()->id ?? 0);
        $policy = $this->rules->policy($selection, 'other', 'private');
        $companyPolicy = $this->rules->policy($selection, 'other', 'company');

        return view('admin.listings.policy', compact('categories', 'selection', 'policy', 'companyPolicy'));
    }

    public function policy(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'moderated' => ['required', 'boolean'], 'fee' => ['nullable', 'string', 'max:20'],
            'renewal_fee' => ['nullable', 'string', 'max:20'], 'renewal_duration' => ['nullable', 'integer', Rule::in([7, 14, 30, 60, 90])],
            'quota_days' => ['nullable', 'integer', 'between:7,90'],
            'plan' => ['nullable', Rule::in(['free', 'premium', 'business', 'pro'])], 'plan_active_limit' => ['nullable', 'integer', 'between:1,120'],
            'plan_photos' => ['nullable', 'integer', 'between:0,30', 'gte:min_photos'], 'plan_free' => ['nullable', 'integer', 'between:0,240'],
            'active_limit' => ['required', 'integer', 'between:1,120'], 'free_per_month' => ['required', 'integer', 'between:0,240'],
            'duration' => ['required', 'integer', Rule::in([7, 14, 30, 60, 90])], 'renewals' => ['required', 'integer', 'between:0,20'],
            'photos' => ['required', 'integer', 'between:0,30'], 'min_photos' => ['required', 'integer', 'between:0,30', 'lte:photos'],
            'company_photo_limit' => ['required', 'integer', 'between:0,30', 'gte:min_photos'], 'company_active_limit' => ['required', 'integer', 'between:1,120'],
            'company_free_per_month' => ['required', 'integer', 'between:0,240'],
            'allowed' => ['required', 'array', 'min:1', 'max:12'], 'allowed.*' => ['distinct', Rule::in(array_keys(config('listings.types')))],
        ]);
        $category = (int) $fields['category_id'];
        $fee = ListingPrice::parse((string) ($fields['fee'] ?? '0'));
        $renewalFee = isset($fields['renewal_fee']) ? ListingPrice::parse((string) $fields['renewal_fee']) : null;
        if (isset($fields['renewal_fee']) && $renewalFee === null) {
            throw ValidationException::withMessages(['renewal_fee' => 'Podaj poprawną kwotę odnowienia w PLN.']);
        }
        if ($fee === null) {
            throw ValidationException::withMessages(['fee' => 'Podaj poprawną kwotę publikacji w PLN.']);
        }
        DB::transaction(function () use ($category, $fields, $fee, $renewalFee, $request): void {
            Category::query()->lockForUpdate()->findOrFail($category);
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->firstOrFail(['id']);
            $previous = DB::table('category_listing_rules')->where('category_id', $category)->first();
            $change = $previous ? json_decode($previous->policy, true, flags: JSON_THROW_ON_ERROR) : [];
            foreach (['active_limit', 'free_per_month', 'duration', 'renewals', 'photos', 'min_photos'] as $setting) {
                $change[$setting] = (int) $fields[$setting];
            }
            $change['allowed'] = $fields['allowed'];
            $change['fee_grosze'] = $fee;
            $change['moderated'] = (bool) $fields['moderated'];
            if (array_key_exists('renewal_fee', $fields)) {
                $change['renewal_fee_grosze'] = $renewalFee;
            }
            foreach (['renewal_duration', 'quota_days'] as $name) {
                if (isset($fields[$name])) {
                    $change[$name] = (int) $fields[$name];
                }
            }
            if (isset($fields['plan'])) {
                $plan = $fields['plan'];
                foreach (['plan_active_limit' => 'active_limit', 'plan_photos' => 'photos', 'plan_free' => 'free_per_month'] as $input => $config) {
                    if (isset($fields[$input])) {
                        $change['plans'][$plan][$config] = (int) $fields[$input];
                    }
                }
            }
            $change['accounts']['company'] = array_replace($change['accounts']['company'] ?? [], [
                'photos' => (int) $fields['company_photo_limit'], 'active_limit' => (int) $fields['company_active_limit'],
                'free_per_month' => (int) $fields['company_free_per_month'],
            ]);
            DB::table('category_listing_rules')->updateOrInsert(['category_id' => $category], [
                'policy' => json_encode($change, JSON_THROW_ON_ERROR),
                'definitions' => $previous->definitions ?? '[]',
            ]);
            AccountAudit::record('admin.listing.policy', null, $request->user(), ['category_id' => $category]);
        });
        $this->rules->invalidate();

        return to_route('admin.listings.policy', ['category' => $category])->with('notice', 'Zapisano politykę publikacji.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->query($this->filters($request))->reorder('id');
        AccountAudit::record('admin.listing.export', null, $request->user());

        return response()->streamDownload(static function () use ($query): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }
            fputcsv($file, ['public_id', 'status', 'kind', 'published_at', 'expires_at', 'price_grosze'], ',', '"', '');
            foreach ($query->limit(5000)->cursor() as $item) {
                fputcsv($file, [$item->public_id, $item->status, $item->kind, $item->published_at, $item->expires_at, $item->price_grosze], ',', '"', '');
            }
            fclose($file);
        }, 'raport-ogloszen.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function reports(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(['open', 'resolved', 'dismissed', 'appealed'])],
            'sprawa' => ['nullable', 'ulid']]);
        $status = $filters['status'] ?? null;
        $reports = DB::table('listing_reports as reports')->join('listings', 'listings.id', '=', 'reports.listing_id')
            ->select('reports.*', 'listings.public_id as listing_public_id', 'listings.title as listing_title')
            ->when($status, fn ($query) => $query->where('reports.status', $status))
            ->when($filters['sprawa'] ?? null, fn ($query, $id) => $query->where('reports.public_id', $id))
            ->orderByRaw("FIELD(reports.status,'appealed','open','resolved','dismissed')")->orderByDesc('reports.id')
            ->simplePaginate(15)->withQueryString();

        return view('admin.listings.reports', compact('reports', 'status'));
    }

    public function resolveReport(Request $request, string $reportId): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['resolved', 'dismissed'])], 'decision' => ['required', 'string', 'min:10', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'], 'confirm' => ['accepted']]);
        DB::transaction(static function () use ($request, $reportId, $data): void {
            $report = DB::table('listing_reports')->where('public_id', $reportId)->lockForUpdate()->first();
            abort_unless($report && in_array($report->status, ['open', 'appealed'], true), 409);
            $listing = Listing::query()->lockForUpdate()->findOrFail($report->listing_id);
            $actor = $request->user();
            abort_if($listing->owner_id === $actor->id, 403);
            DB::table('listing_reports')->where('id', $report->id)->update([
                'status' => $data['status'], 'decision' => $data['decision'], 'internal_note' => $data['note'] ?? null,
                'moderator_id' => $actor->id, 'updated_at' => now(),
            ]);
            ListingLifecycle::event($listing, $listing->status, 'report.'.$data['status'], $actor->id, $data['decision'], $data['note'] ?? null,
                'report:'.$reportId.':'.($report->status === 'appealed' ? 'appeal' : 'initial'));
        }, 3);

        return back()->with('notice', 'Zapisano rozstrzygnięcie zgłoszenia.');
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate(['status' => ['nullable', Rule::in(array_keys(Listing::STATUSES))], 'q' => ['nullable', 'string', 'max:80'],
            'kind' => ['nullable', Rule::in(array_keys(config('listings.types')))], 'category' => ['nullable', 'integer', 'exists:categories,id'],
            'location' => 'nullable|integer|exists:locations,id', 'owner' => 'nullable|ulid', 'company' => 'nullable|ulid',
            'since' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d',
            'min_price' => 'nullable|integer|min:0|max:100000000', 'max_price' => 'nullable|integer|min:0|max:100000000',
            'promoted' => 'nullable|boolean', 'reports' => 'nullable|integer|between:1,20',
            'sort' => ['nullable', Rule::in(['new', 'old', 'expires'])], 'page' => ['nullable', 'integer', 'between:1,2000']]);
    }

    /** @param array<string, mixed> $filters
     * @return Builder<Listing>
     */
    private function query(array $filters): Builder
    {
        $query = Listing::query()
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['kind'] ?? null, fn ($query, $value) => $query->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.kind')), kind) = ?", [$value]))
            ->when($filters['category'] ?? null, fn ($query, $value) => $query->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.category_id')), category_id) = ?", [$value]))
            ->when($filters['location'] ?? null, fn ($query, $value) => $query->where('location_id', $value))
            ->when($filters['owner'] ?? null, fn ($query, $value) => $query->whereIn('owner_id', DB::table('users')->where('public_id', $value)->select('id')))
            ->when($filters['company'] ?? null, fn ($query, $value) => $query->whereIn('company_site_id', DB::table('company_sites')->where('public_id', $value)->select('id')))
            ->when($filters['since'] ?? null, fn ($query, $value) => $query->where('created_at', '>=', Carbon::parse($value, 'Europe/Warsaw')->utc()))
            ->when($filters['until'] ?? null, fn ($query, $value) => $query->where('created_at', '<', Carbon::parse($value, 'Europe/Warsaw')->addDay()->utc()))
            ->when(isset($filters['min_price']), fn ($query) => $query->where('price_grosze', '>=', (int) $filters['min_price'] * 100))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('price_grosze', '<=', (int) $filters['max_price'] * 100))
            ->when($filters['promoted'] ?? null, fn ($query) => $query->whereIn('id', DB::table('mon_promotions')->where('state', 'running')
                ->whereNotNull('listing_id')->where('starts_at', '<=', now())->where('ends_at', '>', now())->select('listing_id')))
            ->when($filters['reports'] ?? null, fn ($query, $value) => $query->whereIn('id', DB::table('listing_reports')->whereIn('status', ['open', 'appealed'])
                ->groupBy('listing_id')->havingRaw('COUNT(*) >= ?', [(int) $value])->select('listing_id')));
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($query) => $query->where('title', 'like', $term)->orWhere('public_id', $filters['q'])
                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.title')) LIKE ?", [$term]));
        }
        if (($filters['sort'] ?? '') === 'expires') {
            $query->orderBy('expires_at');
        }

        return $query->orderBy('id', ($filters['sort'] ?? '') === 'old' ? 'asc' : 'desc');
    }
}
