<?php

namespace App\Modules\ServiceRequests;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RequestCustomer
{
    public function __construct(private RequestWorkflow $workflow, private RequestOffers $offers, private RequestAwards $awards,
        private RequestThreads $threads, private LeadAccess $leads, private RequestMatching $matching, private RequestCases $cases) {}

    public function index(Request $request): View
    {
        $state = $request->validate(['state' => ['nullable', Rule::in(array_keys(RequestData::STATES))]])['state'] ?? null;
        $jobs = DB::table('service_requests')->where('owner_id', $request->user()->id)
            ->when($state !== null, static fn ($query) => $query->where('state', $state))->orderByDesc('id')->simplePaginate(18)->withQueryString();
        $saved = RequestCatalog::listing()->join('request_bookmarks as b', 'b.request_id', '=', 'j.id')
            ->where('b.user_id', $request->user()->id)->orderByDesc('b.created_at')->limit(6)->get();
        $cases = DB::table('request_reports as r')->join('service_requests as j', 'j.id', '=', 'r.request_id')
            ->where('r.reporter_id', $request->user()->id)->whereNull('r.company_id')->orderByDesc('r.id')->limit(15)
            ->get(['r.kind', 'r.state', 'r.public_id', 'r.decision', 'j.title']);

        return view('jobs.customer-index', compact('state', 'jobs', 'saved', 'cases'));
    }

    public function show(Request $request, string $id): View
    {
        $job = RequestData::currentCustomer($request, $id);
        $draft = RequestData::decode($job->draft_data);
        $offers = RequestOffers::customerQuery($job)->latest('o.updated_at')->limit(100)->get();
        $matches = DB::table('request_matches as m')->join('company_sites as c', 'c.id', '=', 'm.company_id')
            ->join('users as u', 'u.id', '=', 'c.owner_id')->whereColumn('m.authority_id', 'c.owner_id')
            ->where('c.state', 'published')->where('u.status', 'active')->whereNotNull('u.email_verified_at')
            ->where(['m.request_id' => $job->id, 'm.revision' => $job->published_version])->orderByDesc('m.score')->limit(12)
            ->get(['m.score', 'm.reasons', 'm.invited_at', 'c.name', 'c.slug', 'c.public_id']);
        $events = DB::table('request_events')->where('request_id', $job->id)->orderByDesc('id')->limit(40)->get();
        $award = $job->active_award_id ? $this->awards->active($job) : null;
        $company = $award ? DB::table('company_sites')->where(['id' => $award->company_id, 'owner_id' => $award->authority_id])->first() : null;
        $available = array_keys(RequestData::privateContact($job->id));
        $photos = DB::table('request_images')->where('request_id', $job->id)->whereNull('removed_at')->orderBy('position')->get();
        if ($photos->contains('private', 1)) {
            $available[] = 'photos';
        }
        $permissions = DB::table('request_contact_permissions')->where('request_id', $job->id)->whereNull('revoked_at')
            ->where('expires_at', '>', now())->get()->keyBy('company_id');

        return view('jobs.customer', compact('job', 'draft', 'offers', 'matches', 'events', 'award', 'company', 'available', 'permissions', 'photos'));
    }

    public function image(Request $request, string $id, string $photo, string $size): BinaryFileResponse
    {
        return RequestImages::response(RequestData::currentCustomer($request, $id), $photo, (int) $size, public: false);
    }

    public function compare(Request $request, string $id): View
    {
        $values = $request->validate(['order' => 'nullable|in:price,term,rating,newest', 'shortlist' => 'nullable|boolean']);
        $job = RequestData::currentCustomer($request, $id);
        $query = RequestOffers::customerQuery($job);
        match ($values['order'] ?? 'newest') {
            'price' => $query->orderByRaw('o.amount_grosze IS NULL')->orderBy('o.amount_grosze'),
            'term' => $query->orderByRaw('o.start_on IS NULL')->orderBy('o.start_on'),
            'rating' => $query->orderByDesc('c.rating_rank')->orderByDesc('c.rating_count'),
            default => $query->orderByDesc('o.first_sent_at'),
        };
        $offers = $query->when(! empty($values['shortlist']), static fn ($builder) => $builder->where('n.shortlisted', true))
            ->orderByDesc('o.id')->simplePaginate(6)->withQueryString();

        return view('jobs.compare', compact('job', 'offers'));
    }

    private function offerView(Request $request, string $id, string $offer, string $mode): View
    {
        $job = RequestData::currentCustomer($request, $id);
        $row = RequestOffers::customerOffer($job, $offer);
        if ($mode === 'show' && in_array($row->state, ['sent', 'revised'], true)) {
            $this->offers->mark($job, $row, RequestData::customerActor($request, $job), 'viewed');
            $row->state = 'viewed';
        }
        $data = RequestData::decode($row->snapshot);
        $history = DB::table('request_offer_versions')->where('offer_id', $row->id)->orderByDesc('version')->limit(30)->get(['version', 'created_at']);
        if ($request->has('revision')) {
            abort_unless($mode === 'show' || $mode === 'print', 404);
            $number = (int) $request->validate(['revision' => 'required|integer|min:1'])['revision'];
            $snapshot = DB::table('request_offer_versions')->where(['offer_id' => $row->id, 'version' => $number])->value('snapshot');
            abort_unless($snapshot, 404);
            $data = RequestData::decode($snapshot);
        } else {
            $number = $row->version;
        }

        return view('jobs.offer', compact('job', 'row', 'data', 'mode', 'history', 'number'));
    }

    public function offer(Request $request, string $id, string $offer): View
    {
        return $this->offerView($request, $id, $offer, 'show');
    }

    public function print(Request $request, string $id, string $offer): View
    {
        return $this->offerView($request, $id, $offer, 'print');
    }

    public function preview(Request $request, string $id, string $offer): View
    {
        return $this->offerView($request, $id, $offer, 'choose');
    }

    public function choose(Request $request, string $id, string $offer): RedirectResponse
    {
        $input = $request->validate(['version' => 'required|integer|min:1', 'confirmed' => 'accepted']);
        DB::transaction(function () use ($request, $id, $offer, $input): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $this->awards->choose($job, RequestOffers::customerOffer($job, $offer), RequestData::customerActor($request, $job), (int) $input['version']);
        }, 3);

        return to_route($request->routeIs('guest.job.*') ? 'guest.job.panel' : 'jobs.customer', $id)->with('notice', 'Zapisano wybór wykonawcy. Firma musi jeszcze potwierdzić gotowość.');
    }

    public function note(Request $request, string $id, string $offer): RedirectResponse
    {
        $input = $request->validate(['note' => 'nullable|string|max:700', 'shortlisted' => 'required|boolean']);
        DB::transaction(function () use ($request, $id, $offer, $input): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $this->offers->shortlist(RequestOffers::customerOffer($job, $offer), (bool) $input['shortlisted'], $input['note'] ?? null);
        }, 3);

        return back()->with('notice', 'Zapisano prywatne oznaczenia oferty.');
    }

    public function reject(Request $request, string $id, string $offer): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $offer): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $this->offers->mark($job, RequestOffers::customerOffer($job, $offer), RequestData::customerActor($request, $job), 'rejected');
        }, 3);

        return to_route($request->routeIs('guest.job.*') ? 'guest.job.compare' : 'jobs.compare', $id)->with('notice', 'Zapisano odrzucenie oferty.');
    }

    public function thread(Request $request, string $id, string $offer): RedirectResponse
    {
        $thread = DB::transaction(function () use ($request, $id, $offer): string {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $row = RequestOffers::customerOffer($job, $offer);
            $site = DB::table('company_sites')->where('id', $row->company_id)->lockForUpdate()->first();
            abort_unless($site !== null, 404);

            return $this->threads->open($job, $row, $site, RequestData::customerActor($request, $job));
        }, 3);

        return to_route(RequestThreads::guestThread($thread) ? 'guest.conversation.show' : 'messages.show', $thread);
    }

    public function lifecycle(Request $request, string $id, string $action): RedirectResponse
    {
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d|after_or_equal:'.now()->setTimezone(config('portal.display_timezone'))->toDateString()])['date'] ?? null;
        DB::transaction(function () use ($request, $id, $action, $date): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $actor = RequestData::customerActor($request, $job);
            if (isset(RequestWorkflow::OWNER_ACTIONS[$action])) {
                $this->workflow->ownerChange($job, $actor, $action);
            } else {
                $this->awards->action($job, $actor, null, $action, $date);
            }
        }, 3);

        return to_route($request->routeIs('guest.job.*') ? 'guest.job.panel' : 'jobs.customer', $id)->with('notice', 'Status zlecenia został zaktualizowany.');
    }

    public function consent(Request $request, string $id, string $company): RedirectResponse
    {
        $input = $request->validate(['fields' => 'nullable|array|max:4', 'fields.*' => ['distinct', Rule::in(array_keys(RequestData::CONTACT))]]);
        DB::transaction(function () use ($request, $id, $company, $input): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $site = DB::table('company_sites')->where('public_id', $company)->lockForUpdate()->first();
            abort_unless($site !== null, 404);
            $this->leads->consent($job, $site, RequestData::customerActor($request, $job), $input['fields'] ?? []);
        }, 3);

        return back()->with('notice', 'Zaktualizowano dostęp firmy do danych kontaktowych.');
    }

    public function invite(Request $request, string $id, string $company): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $company): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $this->matching->invite($job, RequestData::customerActor($request, $job), $company);
        }, 3);

        return back()->with('notice', 'Zaproszenie zostało zapisane.');
    }

    public function case(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate(['kind' => 'required|in:appeal,dispute', 'reason' => 'required|string|min:8|max:900']);
        DB::transaction(function () use ($request, $id, $data): void {
            $job = RequestData::currentCustomer($request, $id, lock: true);
            $this->cases->create($job, RequestData::customerActor($request, $job), $data['kind'], $data['reason']);
        }, 3);

        return back()->with('notice', 'Sprawa trafiła do obsługi portalu.');
    }
}
