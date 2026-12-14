<?php

namespace App\Modules\Administration;

use App\Modules\System\QueueHistory;
use App\Modules\System\RecordQueueProbe;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\Rule;

final class QueueAdminController
{
    public function show(Request $request): View
    {
        $filter = $request->validate(['state' => ['nullable', Rule::in(array_keys(QueueHistory::STATES))],
            'type' => ['nullable', Rule::in(array_keys(QueueHistory::TYPES))], 'correlation' => 'nullable|uuid',
            'page' => 'nullable|integer|between:1,1000', 'history' => 'nullable|integer|between:1,1000']);
        $finance = $request->user()->can('finance.reconcile');
        abort_if(str_starts_with($filter['type'] ?? '', 'finance') && ! $finance, 403);
        $history = DB::table('queue_history')->when(! $finance, fn ($q) => $q->where('queue_name', '<>', 'finance'))
            ->when($filter['state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->when($filter['type'] ?? null, fn ($q, $type) => $q->where('job_type', $type))
            ->when($filter['correlation'] ?? null, fn ($q, $uuid) => $q->where('correlation', strtolower($uuid)))
            ->latest('id')->simplePaginate(25, pageName: 'history')->withQueryString();
        $statistics = DB::table('queue_history_days')->where('day', '>=', now()->subDays(6)->toDateString())
            ->when(! $finance, fn ($q) => $q->where('job_type', 'not like', 'finance%'))
            ->groupBy('state')->selectRaw('state, sum(events) as amount')->pluck('amount', 'state');

        return view('admin.queues', [
            'waiting' => DB::table('jobs')->whereNull('reserved_at')->count(),
            'running' => DB::table('jobs')->whereNotNull('reserved_at')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'lastSuccess' => DB::table('admin_cron_runs')->where('status', 'success')->latest('finished_at')->value('finished_at'),
            'lastProbe' => DB::table('audit_events')->where('kind', 'queue_probe')->latest('id')->value('occurred_at'),
            'runs' => DB::table('admin_cron_runs')->latest('id')->simplePaginate(18),
            'history' => $history, 'statistics' => $statistics, 'finance' => $finance,
            'failures' => DB::table('failed_jobs as f')->whereIn('f.queue', ['default', 'portal-system'])->latest('f.id')
                ->limit(25)->select('f.uuid', 'f.queue', 'f.failed_at')
                ->selectSub(DB::table('admin_audit_events')->where(['operation' => 'queue.probe.retry', 'object_type' => 'queue'])
                    ->whereColumn('object_key', 'f.uuid')->limit(1)->select('id'), 'retried')
                ->selectRaw("CASE WHEN f.queue = 'portal-system' AND JSON_VALID(f.payload)
                    THEN JSON_UNQUOTE(JSON_EXTRACT(f.payload, '$.displayName')) = ? ELSE 0 END AS probe", [RecordQueueProbe::class])->get(),
        ]);
    }

    public function detail(Request $request, string $uuid): View
    {
        $row = DB::table('queue_history')->where('correlation', $uuid)
            ->when(! $request->user()->can('finance.reconcile'), fn ($q) => $q->where('queue_name', '<>', 'finance'))->firstOrFail();
        $events = DB::table('queue_history_events')->where('history_id', $row->id)->latest('id')->simplePaginate(25);
        $canCancel = $row->job_type === 'probe' && $row->state === 'pending' && $row->job_id !== null;

        return view('admin.queue-job', compact('row', 'events', 'canCancel'));
    }

    public function cancel(Request $request, string $uuid): RedirectResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:8|max:500'])['reason'];
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($uuid, $reason, $actor): void {
            $entry = DB::table('queue_history')->where(['correlation' => $uuid, 'job_type' => 'probe', 'state' => 'pending'])
                ->firstOrFail();
            $jobs = DB::table('jobs')->where('id', $entry->job_id)->whereNull('reserved_at');
            $job = (clone $jobs)->lockForUpdate()->first();
            abort_unless($job && QueueHistory::isProbe($job) && (json_decode($job->payload, true)['uuid'] ?? null) === $uuid, 409);
            $jobs->delete();
            app(QueueHistory::class)->record($uuid, 'probe', 'portal-system', $entry->job_id, 'cancelled', $entry->attempts, 'cancelled');
            AdminAudit::record($actor, 'queue.probe.cancel', 'queue', $uuid, ['type' => 'probe'], $reason);
        }, 3);

        return to_route('admin.queues.detail', $uuid)->with('notice', 'Anulowano oczekującą próbę kontrolną.');
    }

    public function retryProbe(Request $request, string $uuid): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($uuid, $actor): void {
            $row = DB::table('failed_jobs')->where('uuid', $uuid)->lockForUpdate()->firstOrFail(['queue', 'payload']);
            abort_unless(QueueHistory::isProbe($row), 422);
            abort_if(DB::table('admin_audit_events')->where(['operation' => 'queue.probe.retry', 'object_type' => 'queue', 'object_key' => $uuid])->exists(), 409);

            $probe = (new RecordQueueProbe(intdiv(now()->timestamp, 300)))->beforeCommit();
            Queue::connection('database')->push($probe, '', 'portal-system');
            $history = DB::table('queue_history')->where('correlation', $uuid)->first();
            app(QueueHistory::class)->record($uuid, 'probe', 'portal-system', $history?->job_id, 'retried', $history->attempts ?? 0, 'new-probe');
            AdminAudit::record($actor, 'queue.probe.retry', 'queue', $uuid, ['type' => 'probe']);
        }, 3);

        return to_route('admin.queues')->with('notice', 'Wysłano nowe zadanie kontrolne kolejki.');
    }
}
