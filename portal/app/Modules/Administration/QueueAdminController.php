<?php

namespace App\Modules\Administration;

use App\Modules\System\RecordQueueProbe;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class QueueAdminController
{
    public function show(): View
    {
        return view('admin.queues', [
            'waiting' => DB::table('jobs')->whereNull('reserved_at')->count(),
            'running' => DB::table('jobs')->whereNotNull('reserved_at')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'lastSuccess' => DB::table('admin_cron_runs')->where('status', 'success')->latest('finished_at')->value('finished_at'),
            'lastProbe' => DB::table('audit_events')->where('kind', 'queue_probe')->latest('id')->value('occurred_at'),
            'runs' => DB::table('admin_cron_runs')->latest('id')->simplePaginate(18),
            'queued' => DB::table('jobs')->latest('id')->limit(25)->get(['queue', 'attempts', 'reserved_at', 'available_at', 'created_at']),
            'failures' => DB::table('failed_jobs as f')->whereIn('f.queue', ['default', 'portal-system'])->latest('f.id')
                ->limit(25)->select('f.uuid', 'f.queue', 'f.failed_at')
                ->selectRaw("CASE WHEN f.queue = 'portal-system' AND JSON_VALID(f.payload)
                    THEN JSON_UNQUOTE(JSON_EXTRACT(f.payload, '$.displayName')) = ? ELSE 0 END AS probe", [RecordQueueProbe::class])->get(),
        ]);
    }

    public function retryProbe(Request $request, string $uuid): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($uuid, $actor): void {
            $row = DB::table('failed_jobs')->where('uuid', $uuid)->lockForUpdate()->firstOrFail(['queue', 'payload']);
            $payload = json_decode($row->payload, true);
            abort_unless($row->queue === 'portal-system' && ($payload['displayName'] ?? null) === RecordQueueProbe::class
                && ($payload['data']['commandName'] ?? null) === RecordQueueProbe::class, 422);
            abort_if(DB::table('admin_audit_events')->where(['operation' => 'queue.probe.retry', 'object_type' => 'queue', 'object_key' => $uuid])->exists(), 409);

            $probe = (new RecordQueueProbe(intdiv(now()->timestamp, 300)))->beforeCommit();
            Queue::connection('database')->push($probe, '', 'portal-system');
            AdminAudit::record($actor, 'queue.probe.retry', 'queue', $uuid, ['type' => 'probe']);
        }, 3);

        return to_route('admin.queues')->with('notice', 'Wysłano nowe zadanie kontrolne kolejki.');
    }
}
