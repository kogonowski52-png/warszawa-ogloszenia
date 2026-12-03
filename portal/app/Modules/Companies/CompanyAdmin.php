<?php

namespace App\Modules\Companies;

use App\Modules\Identity\AccountAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CompanyAdmin
{
    public function __construct(private CompanyProfiles $profiles, private CompanyReviews $reviews, private CompanyCases $cases, private CompanyImages $images) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['stan' => ['nullable', 'in:draft,published,suspended,pending'], 'q' => ['nullable', 'string', 'max:120']]);
        $query = DB::table('company_sites');
        if (isset($filters['stan'])) {
            $query->where($filters['stan'] === 'pending' ? 'submission' : 'state', $filters['stan']);
        }
        if (! empty($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(static fn ($match) => $match->where('name', 'like', $term)->orWhere('nip', $filters['q']));
        }
        $rows = $query->orderByDesc('id')->simplePaginate(25, ['public_id', 'name', 'state', 'submission', 'rating_count', 'verified_until'])->withQueryString();

        return view('admin.companies.index', compact('rows', 'filters'));
    }

    public function show(string $company): View
    {
        $site = $this->site($company);
        $registry = CompanyData::decode($site->registry);
        $data = CompanyData::decode($site->draft_data);
        $entries = DB::table('company_entries')->where('company_id', $site->id)->whereNull('removed_at')->orderBy('kind')->orderBy('position')
            ->limit(300)->get(['kind', 'title', 'draft_data']);
        $photos = DB::table('company_assets')->where('company_id', $site->id)->whereNull('review_id')->whereNull('removed_at')
            ->orderBy('position')->limit(60)->get(['public_id', 'kind']);
        $history = DB::table('company_changes as log')->leftJoin('users as u', 'u.id', '=', 'log.actor_id')->where('log.company_id', $site->id)
            ->when(! Gate::allows('companies.verify'), static fn ($query) => $query->where('log.action', 'not like', 'case_%')->where('log.action', '<>', 'owner_transferred'))
            ->orderByDesc('log.id')->simplePaginate(25, ['log.action', 'log.detail', 'log.created_at', 'u.name']);
        $tiers = DB::table('company_tiers')->orderBy('monthly_grosze')->pluck('label', 'code');
        $plan = CompanyPlans::active($site->id);
        $grants = DB::table('company_grants')->where('company_id', $site->id)->orderByDesc('id')->limit(12)->get(['tier', 'reason', 'starts_at', 'ends_at', 'revoked_at']);
        $locations = CompanyData::locations();
        $categories = CompanyData::categories();

        return view('admin.companies.show', compact('site', 'registry', 'data', 'entries', 'photos', 'history', 'tiers', 'plan', 'grants', 'locations', 'categories'));
    }

    public function moderate(Request $request, string $company): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:approve,changes,suspend,restore'], 'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:5', 'max:600']]);
        DB::transaction(fn () => $this->profiles->moderate($this->site($company, lock: true), $request->user(),
            $input['action'], (int) $input['version'], $input['reason']), 3);

        return to_route('admin.companies.show', $company)->with('notice', 'Zapisano decyzję o wizytówce.');
    }

    public function image(Request $request, string $company, string $asset, string $size): BinaryFileResponse
    {
        $site = $this->site($company);
        $belongs = DB::table('company_assets')->where(['company_id' => $site->id, 'public_id' => $asset])->whereNull('review_id')->exists();
        abort_unless($belongs, 404);
        CompanyData::audit($site->id, $request->user(), 'moderation_image', ['asset' => $asset]);

        return $this->images->deliver($site, $asset, $size, public: false);
    }

    public function grant(Request $request, string $company): RedirectResponse
    {
        $input = $request->validate(['tier' => ['required', Rule::exists('company_tiers', 'code')], 'days' => ['required', 'integer', 'between:1,365'],
            'reason' => ['required', 'string', 'min:8', 'max:400']]);
        DB::transaction(fn () => CompanyPlans::apply($this->site($company, lock: true), $request->user(), $input['tier'], $input['reason'], (int) $input['days']), 3);

        return back()->with('notice', 'Zapisano uprawnienia firmowe.');
    }

    public function reviewQueue(Request $request): View
    {
        $filter = $request->validate(['stan' => ['nullable', 'in:pending,published,rejected,hidden,answers']])['stan'] ?? 'pending';
        $query = DB::table('company_reviews as r')->join('company_sites as s', 's.id', '=', 'r.company_id');
        $filter === 'answers' ? $query->whereNotNull('r.answer_pending') : $query->where('r.state', $filter);
        $rows = $query->orderByDesc('r.id')->simplePaginate(25, ['r.public_id', 'r.state', 'r.rating', 'r.flag', 's.name', 'r.updated_at'])->withQueryString();

        return view('admin.companies.reviews', compact('filter', 'rows'));
    }

    public function review(Request $request, string $review): View
    {
        $item = $this->findReview($review);
        $site = DB::table('company_sites')->where('id', $item->company_id)->first();
        $history = DB::table('company_review_history')->where('review_id', $item->id)->orderByDesc('id')->limit(30)->get();
        $photos = DB::table('company_assets')->where('review_id', $item->id)->whereNull('removed_at')->get(['public_id']);
        CompanyData::audit($site->id, $request->user(), 'review_evidence', ['review' => $review]);

        return view('admin.companies.review', compact('site', 'item', 'history', 'photos'));
    }

    public function reviewImage(Request $request, string $review, string $asset, string $size): BinaryFileResponse
    {
        $item = $this->findReview($review);
        abort_unless(DB::table('company_assets')->where(['review_id' => $item->id, 'public_id' => $asset])->exists(), 404);
        $site = DB::table('company_sites')->where('id', $item->company_id)->first();
        CompanyData::audit($site->id, $request->user(), 'review_image', ['review' => $review, 'asset' => $asset]);

        return $this->images->deliver($site, $asset, $size, public: false);
    }

    public function judgeReview(Request $request, string $review): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:publish,reject,hide,accept_answer,reject_answer'], 'reason' => ['required', 'string', 'min:5', 'max:600']]);
        DB::transaction(function () use ($request, $review, $input): void {
            $known = $this->findReview($review);
            $site = DB::table('company_sites')->where('id', $known->company_id)->lockForUpdate()->first();
            $item = DB::table('company_reviews')->where('id', $known->id)->lockForUpdate()->first();
            $this->reviews->moderate($site, $request->user(), $item, $input['action'], $input['reason']);
        }, 3);

        return to_route('admin.companies.review', $review)->with('notice', 'Zapisano decyzję o opinii.');
    }

    public function cases(Request $request, string $kind): View
    {
        $this->canCase($kind);
        $state = $request->validate(['stan' => ['nullable', Rule::in(array_keys(CompanyCases::STATES))]])['stan'] ?? null;
        $query = DB::table('company_cases as c')->join('company_sites as s', 's.id', '=', 'c.company_id')->where('c.kind', $kind);
        if ($state !== null) {
            $query->where('c.state', $state);
        }
        $rows = $query->orderByRaw("c.state IN ('pending','details') DESC")->orderByDesc('c.id')
            ->simplePaginate(25, ['c.public_id', 'c.state', 'c.created_at', 's.name'])->withQueryString();

        return view('admin.companies.cases', compact('rows', 'kind', 'state'));
    }

    public function caseView(Request $request, string $case): View
    {
        $item = $this->findCase($case);
        $site = DB::table('company_sites')->where('id', $item->company_id)->first();
        $requester = DB::table('users')->where('id', $item->requester_id)->first(['name', 'public_id']);
        $history = DB::table('company_changes')->where('company_id', $site->id)->where('action', 'like', 'case_%')
            ->where('detail->case', $case)->orderByDesc('id')->limit(30)->get(['action', 'detail', 'created_at']);
        $review = $item->review_id === null ? null : DB::table('company_reviews')->where('id', $item->review_id)->value('public_id');
        CompanyData::audit($site->id, $request->user(), 'case_evidence', ['case' => $case]);

        return view('admin.companies.case', compact('site', 'item', 'requester', 'history', 'review'));
    }

    public function judgeCase(Request $request, string $case): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:approved,rejected,revoked,details'], 'reason' => ['required', 'string', 'min:10', 'max:600'],
            'days' => ['nullable', 'integer', 'between:7,365'], 'checks' => ['nullable', 'list', 'max:4'],
            'checks.*' => ['distinct', Rule::in(array_keys(CompanyCases::CHECKS))]]);
        DB::transaction(function () use ($request, $case, $input): void {
            $known = $this->findCase($case);
            $site = DB::table('company_sites')->where('id', $known->company_id)->lockForUpdate()->first();
            $item = DB::table('company_cases')->where('id', $known->id)->lockForUpdate()->first();
            $this->cases->decide($site, $item, $request->user(), $input['action'], $input['reason'], $input['checks'] ?? [], (int) ($input['days'] ?? 180));
        }, 3);

        return to_route('admin.companies.case', $case)->with('notice', 'Zapisano rozstrzygnięcie sprawy.');
    }

    public function settings(): View
    {
        $tiers = DB::table('company_tiers')->orderBy('monthly_grosze')->get();
        $options = CompanyData::options();
        $topics = DB::table('categories as c')->leftJoin('company_categories as a', 'a.category_id', '=', 'c.id')
            ->where('c.is_active', true)->orderBy('c.name')->get(['c.id', 'c.name', 'a.allowed']);

        return view('admin.companies.settings', compact('options', 'tiers', 'topics'));
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate(['image_kib' => ['required', 'integer', 'between:256,4096'], 'quota_mb' => ['required', 'integer', 'between:16,1024'],
            'case_days' => ['required', 'integer', 'between:30,730'], 'invite_per_day' => ['required', 'integer', 'between:1,30']]);
        DB::transaction(static function () use ($request, $data): void {
            DB::table('company_settings')->where('id', 1)->update(['options' => CompanyData::json(array_map('intval', $data))]);
            AccountAudit::record('admin.company.settings', null, $request->user(), $data);
        });
        Cache::forget('companies.options');

        return back()->with('notice', 'Zapisano ustawienia katalogu.');
    }

    public function category(Request $request): RedirectResponse
    {
        $data = $request->validate(['category_id' => ['required', 'integer', Rule::exists('categories', 'id')], 'allowed' => ['required', 'boolean']]);
        DB::transaction(static function () use ($request, $data): void {
            DB::table('company_categories')->updateOrInsert(['category_id' => $data['category_id']], ['allowed' => (bool) $data['allowed']]);
            AccountAudit::record('admin.company.category', null, $request->user(), $data);
        });
        Cache::forget('companies.allowed_categories');

        return back()->with('notice', 'Zapisano dostępność kategorii.');
    }

    public function tier(Request $request, string $tier): RedirectResponse
    {
        $rules = [];
        foreach (['portfolio', 'members', 'services', 'prices', 'branches', 'gallery'] as $name) {
            $rules[$name] = ['required', 'integer', 'between:0,300'];
        }
        $data = $request->validate($rules + ['monthly_grosze' => ['required', 'integer', 'between:0,10000000'],
            'extended' => ['nullable', 'boolean'], 'analytics' => ['nullable', 'boolean'], 'hide_ads' => ['nullable', 'boolean']]);
        $price = $tier === 'free' ? 0 : (int) $data['monthly_grosze'];
        unset($data['monthly_grosze']);
        $options = array_map('intval', $data) + ['extended' => false, 'analytics' => false, 'hide_ads' => false];
        DB::transaction(static function () use ($request, $tier, $price, $options): void {
            DB::table('company_tiers')->where('code', $tier)->update(['monthly_grosze' => $price, 'rules' => CompanyData::json($options)]);
            AccountAudit::record('admin.company.tier', null, $request->user(), ['tier' => $tier, 'rules' => $options, 'monthly_grosze' => $price]);
        });

        return back()->with('notice', 'Zapisano parametry pakietu.');
    }

    public function report(): View
    {
        $counters = DB::table('company_sites')->groupBy('state')->selectRaw('state,COUNT(*) AS total')->pluck('total', 'state');
        $entries = DB::table('company_entries')->whereNotNull('public_data')->groupBy('kind')->selectRaw('kind,COUNT(*) AS total')->pluck('total', 'kind');
        $reviews = DB::table('company_reviews')->groupBy('state')->selectRaw('state,COUNT(*) AS total')->pluck('total', 'state');
        $inquiries = DB::table('company_inquiries')->where('created_at', '>=', now()->subDays(30))->count();
        $threads = DB::table('message_threads')->whereNotNull('company_site_id')->where('created_at', '>=', now()->subDays(30))
            ->groupBy('company_state')->selectRaw('company_state, COUNT(*) AS total')->pluck('total', 'company_state');

        return view('admin.companies.report', compact('counters', 'entries', 'reviews', 'inquiries', 'threads'));
    }

    public function export(Request $request): StreamedResponse
    {
        AccountAudit::record('admin.company.export', null, $request->user());

        return response()->streamDownload(static function (): void {
            $fp = fopen('php://output', 'wb');
            fputcsv($fp, ['Identyfikator', 'Stan', 'Liczba opublikowanych opinii', 'Wyświetlenia'], ';', escape: '');
            foreach (DB::table('company_sites')->select('id', 'public_id', 'state', 'rating_count', 'views_count')->lazyById(250) as $row) {
                fputcsv($fp, [$row->public_id, $row->state, $row->rating_count, $row->views_count], ';', escape: '');
            }
            fclose($fp);
        }, 'raport-katalogu-firm.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function site(string $publicId, bool $lock = false): stdClass
    {
        $query = DB::table('company_sites')->where('public_id', $publicId);
        $site = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($site !== null, 404);

        return $site;
    }

    private function findReview(string $id): stdClass
    {
        $review = DB::table('company_reviews')->where('public_id', $id)->first();
        abort_unless($review !== null, 404);

        return $review;
    }

    private function findCase(string $id): stdClass
    {
        $case = DB::table('company_cases')->where('public_id', $id)->first();
        abort_unless($case !== null, 404);
        $this->canCase($case->kind);

        return $case;
    }

    private function canCase(string $kind): void
    {
        Gate::authorize(in_array($kind, ['verify', 'ownership'], true) ? 'companies.verify' : 'companies.moderate');
    }
}
