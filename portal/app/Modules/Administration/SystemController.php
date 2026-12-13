<?php

namespace App\Modules\Administration;

use App\Modules\Core\PortalInstallation;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SystemController
{
    public function dashboard(Request $request, DashboardRead $dashboard): View
    {
        $period = AdminPeriod::fromRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        return view('admin.dashboard', [
            'period' => $period, 'snapshot' => $dashboard->read($actor, $period),
        ]);
    }

    public function audit(Request $request): View
    {
        return view('admin.audit', [
            'administrative' => $this->auditQuery($request)->latest('a.id')->simplePaginate(25)->withQueryString(),
            'events' => DB::table('audit_events')->select(['kind', 'occurred_at'])->orderByDesc('id')->simplePaginate(25, pageName: 'system'),
            'accountEvents' => DB::table('account_events')
                ->leftJoin('users as actor', 'actor.id', '=', 'account_events.actor_id')
                ->leftJoin('users as subject', 'subject.id', '=', 'account_events.subject_id')
                ->select('account_events.kind', 'account_events.details', 'account_events.occurred_at', 'actor.name as operator', 'subject.name as account')
                ->orderByDesc('account_events.id')->simplePaginate(25, pageName: 'konta'),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', ['state' => PortalInstallation::state()]);
    }

    public function auditExport(Request $request): StreamedResponse
    {
        $query = $this->auditQuery($request);
        $lastId = DB::table('admin_audit_events')->max('id');
        /** @var User $actor */
        $actor = $request->user();
        AdminAudit::record($actor, 'audit.export', 'audit', 'local', ['max_id' => (int) $lastId]);

        return response()->streamDownload(static function () use ($query, $lastId): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                return;
            }
            fputcsv($stream, ['Czas UTC', 'Korelacja', 'Operator ID', 'Operacja', 'Typ', 'Identyfikator', 'Pola', 'Uzasadnienie', 'Wynik'], ';', escape: '');
            $count = 0;
            foreach ($query->where('a.id', '<=', (int) $lastId)->lazyById(200, 'a.id', 'id') as $row) {
                $fields = [$row->occurred_at, $row->correlation, $row->actor_id, $row->operation, $row->object_type,
                    $row->object_key, $row->fields, $row->reason, $row->result];
                $safe = array_map(static fn ($value) => is_string($value) && preg_match('/\A[\x00-\x20]*[=+@-]/', $value) ? "'".$value : $value, $fields);
                fputcsv($stream, $safe, ';', escape: '');
                if (++$count === 10_000) {
                    break;
                }
            }
            fclose($stream);
        }, 'audyt-panelu.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function auditQuery(Request $request): Builder
    {
        $input = $request->validate([
            'operation' => 'nullable|regex:/\A[a-z0-9._-]{2,64}\z/',
            'object' => 'nullable|regex:/\A[a-z0-9._-]{2,48}\z/',
            'correlation' => 'nullable|ulid',
            'operator' => 'nullable|integer|min:1',
            'since' => 'nullable|date_format:Y-m-d',
        ]);
        $since = isset($input['since']) ? Carbon::parse($input['since'], 'Europe/Warsaw')->utc() : now()->subDays(30);
        /** @var User $actor */
        $actor = $request->user();

        return DB::table('admin_audit_events as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')
            ->where('a.occurred_at', '>=', $since)
            ->whereNotIn('a.object_type', OperationsController::hiddenAuditTypes($actor))
            ->when($input['operation'] ?? null, fn ($query, $value) => $query->where('a.operation', $value))
            ->when($input['object'] ?? null, fn ($query, $value) => $query->where('a.object_type', $value))
            ->when($input['correlation'] ?? null, fn ($query, $value) => $query->where('a.correlation', $value))
            ->when($input['operator'] ?? null, fn ($query, $value) => $query->where('a.actor_id', $value))
            ->select('a.*', 'u.name as operator');
    }
}
