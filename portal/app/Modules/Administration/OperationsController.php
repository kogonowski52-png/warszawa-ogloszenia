<?php

namespace App\Modules\Administration;

use App\Modules\Core\PortalInstallation;
use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use stdClass;

final class OperationsController
{
    private const SOURCES = [
        'listing' => ['Oferty i rewizje do moderacji', 'listings.manage', 'listings', 'status', ['awaiting_moderation'], 'title', 'admin.listings.show'],
        'listing-report' => ['Zgłoszenia ogłoszeń i odwołania', 'listings.reports', 'listing_reports', 'status', ['open', 'appealed'], 'reason', 'admin.listings.reports'],
        'company' => ['Wizytówki do moderacji', 'companies.moderate', 'company_sites', 'submission', ['pending'], 'name', 'admin.companies.show'],
        'company-verification' => ['Wnioski o weryfikację firmy', 'companies.verify', 'company_cases', 'state', ['pending', 'details'], 'kind', 'admin.companies.case'],
        'company-report' => ['Zgłoszenia i odwołania w katalogu firm', 'companies.moderate', 'company_cases', 'state', ['pending', 'details'], 'kind', 'admin.companies.case'],
        'review' => ['Opinie o firmach', 'companies.moderate', 'company_reviews', 'state', ['pending'], null, 'admin.companies.review'],
        'job' => ['Zlecenia do moderacji', 'requests.moderate', 'service_requests', 'review_state', ['pending'], 'title', 'jobs.admin.show'],
        'job-report' => ['Zgłoszenia zleceń', 'requests.moderate', 'request_reports', 'state', ['open', 'details'], 'kind', 'jobs.admin.case'],
        'campaign' => ['Kampanie do moderacji', 'advertising.moderate', 'ad_campaigns', 'state', ['submitted'], 'name', 'admin.ads.index'],
        'creative' => ['Kreacje do moderacji', 'advertising.moderate', 'ad_creatives', 'state', ['submitted'], 'title', 'admin.ads.index'],
        'message' => ['Zgłoszenia komunikacji', 'messages.moderate', 'message_reports', 'state', ['open'], 'reason', 'admin.communications.evidence'],
        'finance-claim' => ['Reklamacje płatności', 'finance.reconcile', 'finance_claims', 'state', ['open', 'review'], 'kind', 'admin.finance.section'],
        'finance-issue' => ['Niezgodności finansowe', 'finance.reconcile', 'finance_issues', 'state', ['open'], 'kind', 'admin.finance.section'],
        'support' => ['Zgłoszenia pomocy', 'support.manage', 'support_tickets', 'state', ['new', 'assigned', 'working', 'waiting_user', 'waiting_decision', 'reopened'], 'subject', 'admin.support.show'],
        'registration-risk' => ['Podejrzane rejestracje', 'users.registration-risk', 'registration_cases', 'state', ['open', 'checking', 'held'], 'signal_kind', 'admin.registrations.show'],
    ];

    public const PRIORITIES = ['normal' => 'Zwykły', 'high' => 'Wysoki', 'urgent' => 'Pilny'];

    public const STAGES = ['open' => 'Nowa', 'working' => 'W toku', 'waiting' => 'Wstrzymana', 'done' => 'Opracowana'];

    /** @return list<string> */
    public static function hiddenAuditTypes(User $actor): array
    {
        return array_keys(array_filter(self::SOURCES, static fn (array $source): bool => ! $actor->can($source[1])));
    }

    public function index(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        $sources = array_filter(self::SOURCES, static fn (array $source): bool => $actor->can($source[1]));
        $input = $request->validate(['source' => 'nullable|string|max:40', 'mine' => 'nullable|boolean']);
        $source = $input['source'] ?? array_key_first($sources);
        abort_if($source !== null && ! isset($sources[$source]), 403);
        $mine = $request->boolean('mine');
        $rows = $source === null ? null : $this->query($source)
            ->whereIn('s.'.self::SOURCES[$source][3], self::SOURCES[$source][4])
            ->when($mine, static fn (Builder $query) => $query->where($source === 'support' ? 's.assignee_id' : 'o.assignee_id', $actor->id))
            ->latest('s.id')->simplePaginate(24)->withQueryString();

        return view('admin.operations', compact('sources', 'source', 'rows', 'mine'));
    }

    public function show(string $source, string $key): View|RedirectResponse
    {
        $row = $this->entry($source, $key);
        $label = self::SOURCES[$source][0];
        $destination = $this->destination($source, $row);
        if ($source === 'support' || $source === 'registration-risk') {
            return redirect()->to($destination);
        }
        $events = DB::table('admin_audit_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where(['e.object_type' => $source, 'e.object_key' => $key])->latest('e.id')
            ->simplePaginate(15, ['e.fields', 'e.reason', 'e.occurred_at', 'u.name as operator']);

        return view('admin.operation', compact('source', 'key', 'row', 'label', 'destination', 'events'));
    }

    public function update(Request $request, string $source, string $key): RedirectResponse
    {
        $this->entry($source, $key);
        if ($source === 'support' || $source === 'registration-risk') {
            return redirect()->to($this->destination($source, (object) ['public_id' => $key]));
        }
        $input = $request->validate([
            'stage' => 'required|in:open,working,waiting,done', 'priority' => 'required|in:normal,high,urgent',
            'due' => 'nullable|date_format:Y-m-d\TH:i', 'assignee' => 'nullable|ulid', 'note' => 'nullable|string|max:500',
        ]);
        $assignee = null;
        if (isset($input['assignee'])) {
            $assignee = User::query()->where('public_id', $input['assignee'])->where('status', 'active')
                ->whereNotNull('two_factor_secret')->whereNotNull('email_verified_at')->first();
            if ($assignee === null || ! $assignee->can('portal-admin') || ! $assignee->can(self::SOURCES[$source][1])) {
                throw ValidationException::withMessages(['assignee' => 'Wybierz aktywnego operatora z uprawnieniem do tej kolejki.']);
            }
        }
        $due = isset($input['due']) ? Carbon::createFromFormat('Y-m-d\TH:i', $input['due'], 'Europe/Warsaw')->utc() : null;
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($source, $key, $input, $assignee, $due, $actor): void {
            PortalInstallation::lock();
            DB::table('admin_operations')->updateOrInsert(['source_type' => $source, 'source_key' => $key], [
                'stage' => $input['stage'], 'priority' => $input['priority'], 'due_at' => $due,
                'assignee_id' => $assignee?->id, 'updated_at' => now(),
            ]);
            AdminAudit::record($actor, 'operation.update', $source, $key, [
                'stage' => $input['stage'], 'priority' => $input['priority'], 'assignee_id' => $assignee?->id,
                'due_at' => $due?->toIso8601String(),
            ], $input['note'] ?? null);
        }, 3);

        return to_route('admin.operations.show', [$source, $key])->with('notice', 'Zapisano opracowanie sprawy.');
    }

    private function entry(string $source, string $key): stdClass
    {
        abort_unless(isset(self::SOURCES[$source]), 404);
        Gate::authorize(self::SOURCES[$source][1]);
        $column = $source === 'finance-issue' ? 's.id' : 's.public_id';
        abort_unless($source === 'finance-issue' ? ctype_digit($key) : strlen($key) === 26, 404);

        return $this->query($source)->where($column, $key)->firstOrFail();
    }

    private function query(string $source): Builder
    {
        [, , $table, $state, , $title] = self::SOURCES[$source];
        $key = $source === 'finance-issue' ? 's.id' : 's.public_id';
        $query = DB::table($table.' as s')->leftJoin('admin_operations as o', static fn ($join) => $join
            ->on('o.source_key', '=', $key)->where('o.source_type', $source))
            ->leftJoin('users as u', 'u.id', '=', 'o.assignee_id')
            ->select($key.' as public_id', 's.'.$state.' as domain_state', 'o.stage', 'o.priority', 'o.due_at', 'u.name as assignee', 'u.public_id as assignee_public');
        if ($title !== null) {
            $query->addSelect('s.'.$title.' as title');
        }
        if ($source === 'company-verification' || $source === 'company-report') {
            $query->whereIn('s.kind', $source === 'company-verification' ? ['verify', 'ownership'] : ['profile_report', 'review_report', 'review_appeal']);
        }
        if ($source === 'finance-claim' || $source === 'finance-issue') {
            $mode = $this->financeMode();
            $query->leftJoin('finance_orders as f', 'f.id', '=', 's.order_id')
                ->where(static fn (Builder $scope) => $scope->where('f.mode', $mode)->orWhereNull('s.order_id'));
        }
        if ($source === 'support') {
            $query->whereNotNull('s.verified_at')->leftJoin('users as responsible', 'responsible.id', '=', 's.assignee_id')
                ->select('s.public_id', 's.state as domain_state', 's.state as stage', 's.priority', 's.due_at',
                    'responsible.name as assignee', 'responsible.public_id as assignee_public', 's.subject as title');
        }
        if ($source === 'creative') {
            $query->addSelect(['campaign' => DB::table('ad_campaign_creatives as ac')->join('ad_campaigns as ad', 'ad.id', '=', 'ac.campaign_id')
                ->whereColumn('ac.creative_id', 's.id')->orderByDesc('ad.id')->limit(1)->select('ad.public_id')]);
        }

        return $query;
    }

    private function financeMode(): string
    {
        return config('portal.demo') ? 'AUTOMATED_TEST' : (Finance::mode() === 'DISABLED' ? 'LIVE' : Finance::mode());
    }

    private function destination(string $source, stdClass $row): string
    {
        $parameters = match ($source) {
            'listing-report' => ['sprawa' => $row->public_id],
            'campaign' => ['tab' => 'moderacja', 'kampania' => $row->public_id],
            'creative' => array_filter(['tab' => 'moderacja', 'kampania' => $row->campaign]),
            'finance-claim' => ['section' => 'reklamacje', 'sprawa' => $row->public_id, 'mode' => $this->financeMode()],
            'finance-issue' => ['section' => 'uzgadnianie', 'sprawa' => $row->public_id, 'mode' => $this->financeMode()],
            default => [$row->public_id],
        };

        return route(self::SOURCES[$source][6], $parameters);
    }
}
