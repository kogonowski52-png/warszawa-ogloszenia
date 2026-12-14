<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyData;
use App\Modules\Listings\ListingPrice;
use App\Modules\Notifications\NotificationPreferences;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RequestBusiness
{
    public function __construct(private RequestOffers $offers, private LeadAccess $leads, private RequestAwards $awards,
        private RequestThreads $threads, private RequestCases $cases, private CatalogTree $tree, private RequestForms $forms) {}

    public function index(Request $request, string $company): View
    {
        $site = CompanyAccess::site($company, $request->user());
        $caps = CompanyAccess::capabilities($site, $request->user());
        abort_unless(array_intersect($caps, ['job_offers', 'lead_access', 'statistics']) !== [], 404);
        $tabs = ['matched' => 'Dopasowania', 'invited' => 'Zaproszenia', 'bookmarks' => 'Zapisane zlecenia', 'offers' => 'Moje oferty',
            'stats' => 'Statystyki', 'limits' => 'Limity i przydziały', 'preferences' => 'Preferencje'];
        $tab = $request->validate(['tab' => ['nullable', Rule::in(array_keys($tabs))]])['tab'] ?? (in_array('job_offers', $caps, true) ? 'matched' : 'stats');
        $state = $request->validate(['state' => ['nullable', Rule::in(array_keys(RequestOffers::STATES))]])['state'] ?? null;
        $rows = $offers = $cases = $ledger = $grants = collect();
        $metrics = $prefs = [];
        $categories = $places = collect();
        $radii = [];
        $authority = ['company_id' => $site->id, 'authority_id' => $site->owner_id];
        if (in_array($tab, ['matched', 'invited', 'bookmarks', 'offers', 'preferences'], true)) {
            abort_unless(in_array('job_offers', $caps, true), 404);
        }
        if (in_array($tab, ['matched', 'invited'], true)) {
            $rows = DB::table('request_matches as m')->join('service_requests as j', 'j.id', '=', 'm.request_id')
                ->leftJoin('locations as l', 'l.id', '=', 'j.location_id')->leftJoin('categories as c', 'c.id', '=', 'j.category_id')
                ->where(['m.company_id' => $site->id, 'm.authority_id' => $site->owner_id, 'j.state' => 'active'])
                ->whereColumn('m.revision', 'j.published_version')->where('j.closes_at', '>', now())->whereNull('m.ignored_at')
                ->where(static fn ($q) => $q->where('j.public_listing', true)->orWhereNotNull('m.invited_at'))
                ->when($tab === 'invited', static fn ($q) => $q->whereNotNull('m.invited_at'))
                ->orderByDesc('m.score')->orderByDesc('j.id')->select('j.public_id', 'j.title', 'j.slug', 'j.schedule', 'j.state', 'j.public_listing',
                    'm.score', 'm.reasons', 'm.invited_at', 'l.name as location_name', 'c.name as category_name')->simplePaginate(18)->withQueryString();
        } elseif ($tab === 'bookmarks') {
            $rows = RequestCatalog::listing()->join('request_bookmarks as b', 'b.request_id', '=', 'j.id')
                ->where('b.user_id', $request->user()->id)->selectRaw('NULL as score')->orderByDesc('b.created_at')->simplePaginate(18)->withQueryString();
        } elseif ($tab === 'offers') {
            $offers = DB::table('request_offers as o')->join('service_requests as j', 'j.id', '=', 'o.request_id')
                ->where(['o.company_id' => $site->id, 'o.authority_id' => $site->owner_id])
                ->when($state, static fn ($q) => $q->where('o.state', $state))->latest('o.updated_at')
                ->select('o.*', 'j.public_id as job_id', 'j.title', 'j.state as job_state')->simplePaginate(18)->withQueryString();
        } elseif ($tab === 'stats') {
            abort_unless(in_array('statistics', $caps, true) || in_array('job_offers', $caps, true), 404);
            $metrics = RequestMetrics::company($site);
        } elseif ($tab === 'limits') {
            abort_unless(in_array('lead_access', $caps, true), 404);
            $grants = DB::table('lead_grants')->where($authority)->latest('id')->limit(25)->get();
            $ledger = DB::table('lead_ledger as l')->leftJoin('lead_grants as g', 'g.id', '=', 'l.grant_id')
                ->leftJoin('lead_access as a', 'a.id', '=', 'l.access_id')->where('l.company_id', $site->id)
                ->where(static fn ($q) => $q->where('g.authority_id', $site->owner_id)->orWhere('a.authority_id', $site->owner_id))
                ->latest('l.id')->limit(30)->get(['l.kind', 'l.units', 'l.reason', 'l.created_at']);
            $cases = DB::table('request_reports')->where('company_id', $site->id)->where('company_authority_id', $site->owner_id)->latest('id')->limit(15)->get();
        } else {
            $selected = DB::table('request_company_preferences')->where($authority)->first();
            $prefs = RequestData::decode($selected?->options) + ['enabled' => (bool) ($selected->enabled ?? true)];
            $categories = $this->forms->groups();
            $places = $this->tree->places();
            $radii = $this->tree->radii();
        }
        $settings = RequestData::options();

        return view('jobs.business.index', compact('site', 'caps', 'tab', 'tabs', 'rows', 'offers', 'state', 'metrics', 'ledger', 'grants', 'cases',
            'prefs', 'categories', 'places', 'radii', 'settings'));
    }

    public function offer(Request $request, string $company, string $id): View
    {
        $site = CompanyAccess::site($company, $request->user(), 'job_offers');
        $job = RequestData::row($id);
        abort_unless(RequestOffers::publicForCompany($job, $site), 404);
        $offer = RequestOffers::forCompany($job, $site)->first();
        $data = RequestData::decode($offer?->draft_data);
        $visible = RequestOffers::visibleTerms($job, $site);
        $public = $visible ? RequestData::decode($job->public_data) : [];
        if (! $visible) {
            $job->title = 'Zlecenie z archiwum ofert';
        }
        $editable = RequestOffers::eligible($job, $site) && ! in_array($offer?->state, ['chosen', 'withdrawn', 'rejected'], true);
        $entries = DB::table('company_entries')->where('company_id', $site->id)->whereIn('kind', ['project', 'service'])->whereNotNull('public_data')
            ->orderBy('title')->limit(100)->get(['public_id', 'title', 'kind']);
        $award = $offer?->state === 'chosen' && $job->active_award_id ? $this->awards->active($job) : null;
        $published = $offer?->version ? RequestData::decode(DB::table('request_offer_versions')->where(['offer_id' => $offer->id, 'version' => $offer->version])->value('snapshot')) : [];
        $caps = CompanyAccess::capabilities($site, $request->user());

        return view('jobs.business.offer', compact('site', 'job', 'offer', 'data', 'public', 'editable', 'entries', 'award', 'published', 'caps'));
    }

    public function save(Request $request, string $company, string $id): RedirectResponse
    {
        $submit = $request->validate(['action' => 'required|in:draft,send'])['action'] === 'send';
        DB::transaction(function () use ($request, $company, $id, $submit): void {
            $job = RequestData::row($id, lock: true);
            $site = CompanyAccess::site($company, $request->user(), 'job_offers', lock: true);
            $this->offers->save($request, $job, $site, $submit);
        }, 3);

        return to_route('jobs.business.offer', [$company, $id])->with('notice', $submit ? 'Oferta przekazana klientowi.' : 'Szkic oferty zapisany.');
    }

    public function action(Request $request, string $company, string $id, string $action): RedirectResponse
    {
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d|after_or_equal:'.now()->setTimezone(config('portal.display_timezone'))->toDateString()])['date'] ?? null;
        DB::transaction(function () use ($request, $company, $id, $action, $date): void {
            $job = RequestData::row($id, lock: true);
            $site = CompanyAccess::site($company, $request->user(), 'job_offers', lock: true);
            if ($action === 'ignore') {
                DB::table('request_matches')->where(['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id])
                    ->update(['ignored_at' => now()]);

                return;
            }
            $offer = RequestOffers::forCompany($job, $site)->where('version', '>', 0)->first();
            abort_unless($offer !== null, 404);
            if (in_array($action, ['waiting', 'withdrawn'], true)) {
                $this->offers->mark($job, $offer, $request->user(), $action);
            } else {
                $this->awards->action($job, $request->user(), $site, $action, $date);
            }
        }, 3);

        return $action === 'ignore' ? to_route('jobs.business.index', $company) : to_route('jobs.business.offer', [$company, $id])->with('notice', 'Zaktualizowano zlecenie.');
    }

    public function thread(Request $request, string $company, string $id): RedirectResponse
    {
        $thread = DB::transaction(function () use ($request, $company, $id): string {
            $job = RequestData::row($id, lock: true);
            $site = CompanyAccess::site($company, $request->user(), 'job_offers', lock: true);
            abort_unless(CompanyAccess::permitted($site, $request->user(), 'messages'), 404);
            $offer = RequestOffers::forCompany($job, $site)->where('version', '>', 0)->first();
            abort_unless($offer !== null, 404);

            return $this->threads->open($job, $offer, $site, $request->user());
        }, 3);

        return RequestThreads::guestThread($thread) ? to_route('guest.conversation.show', $thread) : to_route('business.inbox.show', [$company, $thread]);
    }

    public function preferences(Request $request, string $company): RedirectResponse
    {
        $data = $request->validate(['enabled' => 'required|boolean', 'in_app' => 'required|boolean',
            'categories' => 'nullable|array|max:30', 'categories.*' => ['integer', 'distinct', Rule::in($this->forms->categories()->keys()->all())],
            'places' => 'nullable|array|max:30', 'places.*' => ['integer', 'distinct', Rule::exists('locations', 'id')->where('is_active', true)],
            'radius' => ['nullable', Rule::in($this->tree->radii())], 'budget_from' => 'nullable|string|max:18',
            'schedules' => 'nullable|array|max:6', 'schedules.*' => ['distinct', Rule::in(array_keys(RequestData::SCHEDULES))],
            'frequency' => ['required', Rule::in(array_keys(NotificationPreferences::FREQUENCIES))]]);
        $budget = isset($data['budget_from']) ? ListingPrice::parse($data['budget_from']) : null;
        if (isset($data['budget_from']) && $budget === null) {
            throw ValidationException::withMessages(['budget_from' => 'Wpisz prawidłową kwotę w PLN.']);
        }
        DB::transaction(static function () use ($request, $company, $data, $budget): void {
            $site = CompanyAccess::site($company, $request->user(), 'job_offers', lock: true);
            DB::table('request_company_preferences')->updateOrInsert(['company_id' => $site->id], ['authority_id' => $site->owner_id,
                'enabled' => (bool) $data['enabled'], 'updated_at' => now(), 'options' => RequestData::json(
                    array_replace(Arr::except($data, ['enabled', 'budget_from']), ['budget' => $budget, 'in_app' => (bool) $data['in_app']]))]);
        }, 3);

        return to_route('jobs.business.index', [$company, 'tab' => 'preferences'])->with('notice', 'Zapisano preferencje zleceń.');
    }

    public function contact(Request $request, string $company, string $id): View
    {
        return DB::transaction(function () use ($request, $company, $id): View {
            $job = RequestData::row($id, lock: true);
            $site = $this->contactSite($request, $company);
            $fields = $this->leads->permission($job, $site);
            $unlocked = DB::table('lead_access')->where(['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id,
                'kind' => 'contact', 'state' => 'consumed'])->exists();
            $data = $unlocked ? Arr::only(RequestData::privateContact($job->id), $fields) : [];
            $photos = $unlocked && in_array('photos', $fields, true) ? DB::table('request_images')->where(['request_id' => $job->id, 'private' => true])
                ->whereNull('removed_at')->orderBy('position')->get(['public_id']) : collect();
            if ($unlocked) {
                RequestData::event($job, $request->user(), 'contact.viewed', details: ['company' => $site->public_id]);
            }

            return view('jobs.business.contact', compact('site', 'job', 'fields', 'unlocked', 'data', 'photos'));
        }, 3);
    }

    private function contactSite(Request $request, string $company): stdClass
    {
        $site = CompanyAccess::site($company, $request->user(), 'lead_access', lock: true);
        abort_unless(CompanyData::publicQuery()->where('c.id', $site->id)->exists(), 404);

        return $site;
    }

    public function unlock(Request $request, string $company, string $id): RedirectResponse
    {
        $request->validate(['confirmed' => 'accepted']);
        DB::transaction(function () use ($request, $company, $id): void {
            $job = RequestData::row($id, lock: true);
            $site = $this->contactSite($request, $company);
            $this->leads->permission($job, $site);
            $this->leads->consume($job, $site, $request->user(), 'contact');
        }, 3);

        return to_route('jobs.business.contact', [$company, $id])->with('notice', 'Dostęp do udostępnionych danych jest aktywny.');
    }

    public function image(Request $request, string $company, string $id, string $photo, string $size): BinaryFileResponse
    {
        return DB::transaction(function () use ($request, $company, $id, $photo, $size): BinaryFileResponse {
            $job = RequestData::row($id, lock: true);
            $fields = $this->leads->permission($job, $this->contactSite($request, $company), used: true);
            abort_unless(in_array('photos', $fields, true) && DB::table('request_images')->where(['request_id' => $job->id,
                'public_id' => $photo, 'private' => true])->whereNull('removed_at')->exists(), 404);

            return RequestImages::response($job, $photo, (int) $size, public: false);
        }, 3);
    }

    public function case(Request $request, string $company, string $id): RedirectResponse
    {
        $data = $request->validate(['kind' => 'required|in:contact,dispute', 'reason' => 'required|string|min:8|max:900']);
        DB::transaction(function () use ($request, $company, $id, $data): void {
            $job = RequestData::row($id, lock: true);
            $site = CompanyAccess::site($company, $request->user(), $data['kind'] === 'contact' ? 'lead_access' : 'job_offers', lock: true);
            if ($data['kind'] === 'dispute') {
                $award = $this->awards->active($job);
                abort_unless($award->company_id === $site->id && $award->authority_id === $site->owner_id, 404);
            }
            $this->cases->create($job, $request->user(), $data['kind'], $data['reason'], $site);
        }, 3);

        return back()->with('notice', 'Zapisano sprawę do wyjaśnienia.');
    }
}
