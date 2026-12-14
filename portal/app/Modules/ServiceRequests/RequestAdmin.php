<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Identity\AccountAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RequestAdmin
{
    public function __construct(private RequestWorkflow $workflow, private RequestCases $cases, private LeadAccess $leads, private CatalogTree $tree) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['tab' => 'nullable|in:moderation,all,active,completed,offers,matched,invites,cases,audit',
            'kind' => ['nullable', Rule::in(array_keys(RequestCases::KINDS))], 'id' => 'nullable|ulid']);
        $tab = $filters['tab'] ?? 'moderation';
        $base = DB::table('service_requests')->where(static fn ($query) => $query->whereNotNull('published_at')
            ->orWhereIn('review_state', ['pending', 'changes', 'rejected']));
        $cases = $log = $offers = $matches = collect();
        $jobs = match ($tab) {
            'all' => $base,
            'active' => $base->where('state', 'active')->where('closes_at', '>', now()),
            'completed' => $base->where('state', 'completed'),
            'moderation' => $base->where('review_state', 'pending'),
            default => null,
        };
        $jobs = $jobs?->when(isset($filters['id']), static fn ($q) => $q->where('public_id', $filters['id']))
            ->orderByDesc('updated_at')->simplePaginate(24)->withQueryString();
        if ($tab === 'cases') {
            $cases = DB::table('request_reports as r')->join('service_requests as j', 'j.id', '=', 'r.request_id')
                ->when(isset($filters['kind']), static fn ($q) => $q->where('r.kind', $filters['kind']))
                ->orderByRaw("r.state IN ('open','details') DESC")->orderByDesc('r.id')
                ->select('r.public_id', 'r.kind', 'r.state', 'r.created_at', 'j.title')->simplePaginate(24)->withQueryString();
        } elseif ($tab === 'audit') {
            $log = DB::table('request_events as e')->join('service_requests as j', 'j.id', '=', 'e.request_id')
                ->whereIn('e.kind', ['submitted', 'moderation.approve', 'moderation.pause', 'moderation.changes', 'moderation.reject',
                    'contractor.chosen', 'contractor.report', 'contractor.finish', 'contact.viewed', 'consent.granted', 'consent.revoked', 'case.opened'])
                ->latest('e.id')->select('e.kind', 'e.created_at', 'j.public_id')->simplePaginate(24)->withQueryString();
        } elseif ($tab === 'offers') {
            $offers = DB::table('request_offers as o')->join('service_requests as j', 'j.id', '=', 'o.request_id')
                ->join('company_sites as c', 'c.id', '=', 'o.company_id')->where('o.version', '>', 0)
                ->latest('o.id')->select('o.state', 'o.version', 'o.first_sent_at', 'c.name', 'j.public_id', 'j.title')->simplePaginate(24)->withQueryString();
        } elseif (in_array($tab, ['matched', 'invites'], true)) {
            $matches = DB::table('request_matches as m')->join('service_requests as j', 'j.id', '=', 'm.request_id')
                ->join('company_sites as c', 'c.id', '=', 'm.company_id')->whereColumn('m.revision', 'j.published_version')
                ->when($tab === 'invites', static fn ($q) => $q->whereNotNull('m.invited_at'))
                ->latest('m.created_at')->select('m.score', 'm.created_at', 'm.invited_at', 'j.title', 'j.public_id', 'c.name')->simplePaginate(24)->withQueryString();
        }

        return view('jobs.admin.index', compact('tab', 'jobs', 'cases', 'log', 'offers', 'matches'));
    }

    public function show(string $id): View
    {
        $job = RequestData::row($id);
        abort_unless($job->published_version > 0 || in_array($job->review_state, ['pending', 'changes', 'rejected'], true), 404);
        $revision = DB::table('request_revisions')->where('request_id', $job->id)->orderByDesc('version')->first();
        $active = RequestData::decode($job->public_data);
        $candidate = RequestData::decode($revision?->snapshot);
        $photos = DB::table('request_images')->where(['request_id' => $job->id, 'private' => false])->whereNull('removed_at')
            ->when($job->review_state !== 'pending', static fn ($q) => $q->whereNotNull('public_position'))->orderBy('position')->get();
        $events = DB::table('request_events')->where('request_id', $job->id)->where('kind', 'like', 'moderation.%')->latest('id')->limit(15)->get();

        return view('jobs.admin.review', compact('job', 'revision', 'active', 'candidate', 'photos', 'events'));
    }

    public function image(string $id, string $photo, string $size): BinaryFileResponse
    {
        $job = RequestData::row($id);
        abort_unless(DB::table('request_images')->where(['request_id' => $job->id, 'public_id' => $photo, 'private' => false])
            ->whereNull('removed_at')->when($job->review_state !== 'pending', static fn ($q) => $q->whereNotNull('public_position'))->exists(), 404);

        return RequestImages::response($job, $photo, (int) $size, public: false);
    }

    public function moderate(Request $request, string $id): RedirectResponse
    {
        $values = $request->validate(['action' => 'required|in:approve,changes,reject,pause', 'version' => 'required|integer|min:1',
            'reason' => 'required|string|min:5|max:600']);
        $initial = RequestData::row($id);
        DB::transaction(function () use ($request, $initial, $id, $values): void {
            if ($initial->guest_owner_id !== null) {
                GuestOwner::query()->lockForUpdate()->findOrFail($initial->guest_owner_id);
            }
            $job = RequestData::row($id, lock: true);
            abort_unless($initial->guest_owner_id === $job->guest_owner_id, 409);
            $this->workflow->moderate($job, $request->user(), $values['action'], (int) $values['version'], $values['reason']);
        }, 3);

        return to_route('jobs.admin.show', $id)->with('notice', 'Zapisano decyzję moderacji.');
    }

    private function caseRow(string $case): stdClass
    {
        $record = DB::table('request_reports as r')->join('service_requests as j', 'j.id', '=', 'r.request_id')
            ->where('r.public_id', $case)->first(['r.*', 'j.public_id as job_id', 'j.title']);
        abort_unless($record !== null, 404);

        return $record;
    }

    public function case(string $case): View
    {
        return view('jobs.admin.case', ['record' => $this->caseRow($case), 'evidence' => null, 'draft' => null]);
    }

    public function evidence(Request $request, string $case): View
    {
        $reason = $request->validate(['purpose' => 'required|string|min:8|max:400'])['purpose'];
        $record = $this->caseRow($case);
        abort_unless(in_array($record->state, ['open', 'details'], true), 409);
        $draft = $evidence = null;
        if ($record->kind === 'appeal') {
            $draft = RequestData::decode(DB::table('request_revisions')->where('request_id', $record->request_id)->latest('version')->value('snapshot'));
        }
        if (in_array($record->kind, ['contact', 'dispute'], true)) {
            $evidence = DB::table('request_awards')->where('request_id', $record->request_id)
                ->when($record->company_id !== null, static fn ($q) => $q->where(['company_id' => $record->company_id, 'authority_id' => $record->company_authority_id]))
                ->when($record->company_id === null, static fn ($q) => $q->where('customer_id', $record->reporter_id))
                ->latest('id')->first(['terms', 'acknowledged_at', 'reported_at', 'completed_at']);
        }
        AccountAudit::record('admin.request.evidence', null, $request->user(), ['case' => $case, 'purpose' => $reason]);

        return view('jobs.admin.case', compact('record', 'evidence', 'draft'));
    }

    public function decide(Request $request, string $case): RedirectResponse
    {
        $data = $request->validate(['state' => 'required|in:details,upheld,dismissed', 'reason' => 'required|string|min:8|max:600', 'refund' => 'nullable|boolean']);
        $row = $this->caseRow($case);
        DB::transaction(function () use ($request, $row, $data): void {
            $job = RequestData::row($row->job_id, lock: true);
            $record = DB::table('request_reports')->where('id', $row->id)->lockForUpdate()->first();
            $this->cases->resolve($job, $record, $request->user(), $data['state'], $data['reason'], (bool) ($data['refund'] ?? false));
        }, 3);

        return back()->with('notice', 'Zapisano decyzję w sprawie.');
    }

    public function settings(Request $request): View
    {
        $id = $request->validate(['category' => 'nullable|integer|min:1'])['category'] ?? null;
        $categories = $this->tree->nodes('category')->where('is_active', true)->sortBy('name');
        $selected = $id ? $categories->get((int) $id) : null;
        $setting = $selected === null ? null : DB::table('request_category_forms')->where('category_id', $selected->id)->first();
        $forms = DB::table('request_form_sets')->orderBy('name')->get(['code', 'name']);
        $products = DB::table('lead_products')->orderBy('price_grosze')->get();
        $options = RequestData::options();

        return view('jobs.admin.settings', compact('categories', 'selected', 'setting', 'forms', 'products', 'options'));
    }

    public function configure(Request $request): RedirectResponse
    {
        $data = $request->validate(['answer_mode' => 'required|in:free,quota,paid_answer,subscription,credits',
            'contact_mode' => 'required|in:free,quota,paid_contact,subscription,credits',
            'free_quota' => 'required|integer|between:0,200', 'max_offers' => 'required|integer|between:1,100',
            'request_days' => 'required|integer|between:1,90', 'max_images' => 'required|integer|between:1,8',
            'image_kib' => 'required|integer|between:128,4096', 'max_alerts' => 'required|integer|between:0,45',
            'minimum_match' => 'required|integer|between:20,100', 'contact_days' => 'required|integer|between:1,90']);
        DB::transaction(static function () use ($request, $data): void {
            DB::table('request_market_settings')->where('id', 1)->update(['options' => RequestData::json($data)]);
            AccountAudit::record('admin.request.settings', null, $request->user(), $data);
        }, 3);
        Cache::forget('jobs.settings');

        return back()->with('notice', 'Zapisano politykę giełdy.');
    }

    public function form(Request $request): RedirectResponse
    {
        $data = $request->validate(['category_id' => 'required|integer|exists:categories,id', 'enabled' => 'required|boolean',
            'form_code' => 'nullable|exists:request_form_sets,code', 'fields' => 'nullable|string|max:20000']);
        $fields = RequestForms::configure($data['fields'] ?? null);
        DB::transaction(static function () use ($request, $data, $fields): void {
            DB::table('request_category_forms')->updateOrInsert(['category_id' => $data['category_id']], ['enabled' => (bool) $data['enabled'],
                'form_code' => $data['form_code'] ?? null, 'fields' => $fields === [] ? null : RequestData::json($fields)]);
            AccountAudit::record('admin.request.form', null, $request->user(), ['category' => $data['category_id']]);
        }, 3);
        Cache::forget('jobs.forms');

        return to_route('jobs.admin.settings', ['category' => $data['category_id']])->with('notice', 'Zapisano formularz kategorii.');
    }

    public function product(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate(['units' => 'required|integer|between:1,1000', 'price_grosze' => 'required|integer|between:0,100000000',
            'max_price_grosze' => 'nullable|integer|gte:price_grosze|max:100000000', 'validity_days' => 'nullable|integer|between:1,730']);
        DB::transaction(static function () use ($request, $code, $data): void {
            $query = DB::table('lead_products')->where('code', $code);
            abort_unless((clone $query)->lockForUpdate()->first() !== null, 404);
            $query->update($data + ['max_price_grosze' => null, 'validity_days' => null]);
            AccountAudit::record('admin.request.product', null, $request->user(), ['product' => $code, ...$data]);
        }, 3);

        return back()->with('notice', 'Zapisano projekt cennika.');
    }

    public function credits(Request $request): View
    {
        $company = $request->validate(['company' => 'nullable|ulid'])['company'] ?? null;
        $site = $company === null ? null : DB::table('company_sites')->where('public_id', $company)->first(['id', 'name', 'public_id', 'owner_id']);
        $recent = DB::table('company_sites')->where('state', 'published')->orderByDesc('id')->limit(30)->get(['public_id', 'name']);
        $grants = $site === null ? collect() : DB::table('lead_grants')->where(['company_id' => $site->id, 'authority_id' => $site->owner_id])->orderByDesc('id')->limit(30)->get();
        $ledger = $site === null ? collect() : DB::table('lead_ledger')->where('company_id', $site->id)->latest('id')->limit(40)->get();
        $key = (string) Str::uuid();

        return view('jobs.admin.credits', compact('site', 'recent', 'grants', 'ledger', 'key'));
    }

    public function grant(Request $request, string $company): RedirectResponse
    {
        $data = $request->validate(['key' => 'required|uuid', 'source' => 'required|in:administration,free', 'kind' => 'required|in:answer,contact',
            'units' => 'required|integer|between:1,1000', 'days' => 'required|integer|between:1,730', 'reason' => 'required|string|min:8|max:600']);
        DB::transaction(fn () => $this->leads->grant($this->lockCompany($company), $request->user(), $data), 3);

        return back()->with('notice', 'Przydział kredytów zapisany.');
    }

    public function adjust(Request $request, string $company, int $grant): RedirectResponse
    {
        $data = $request->validate(['key' => 'required|uuid', 'difference' => 'required|integer|between:-1000,1000|not_in:0',
            'reason' => 'required|string|min:8|max:600']);
        DB::transaction(fn () => $this->leads->adjust($this->lockCompany($company), $request->user(), $grant,
            (int) $data['difference'], $data['key'], $data['reason']), 3);

        return back()->with('notice', 'Korekta kredytów zapisana.');
    }

    private function lockCompany(string $company): stdClass
    {
        $site = DB::table('company_sites')->where('public_id', $company)->lockForUpdate()->first();
        abort_unless($site !== null, 404);

        return $site;
    }

    public function stats(): View
    {
        $metrics = RequestMetrics::marketplace();
        $counts = static fn (string $table, string $column) => DB::table('service_requests as j')->join("$table as a", 'a.id', '=', "j.$column")
            ->where('j.published_at', '>=', now()->subDays(30))->selectRaw('a.name, COUNT(*) AS total')
            ->groupBy('a.id', 'a.name')->orderByDesc('total')->limit(10)->get();
        $categories = $counts('categories', 'category_id');
        $places = $counts('locations', 'location_id');

        return view('jobs.admin.stats', compact('metrics', 'categories', 'places'));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(static function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Wskaźnik (30 dni)', 'Wartość'], ',', '"', '');
            foreach (RequestMetrics::marketplace() as $label => $value) {
                fputcsv($out, [$label, $value], ',', '"', '');
            }
            fclose($out);
        }, 'gielda-zlecen-30-dni.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
