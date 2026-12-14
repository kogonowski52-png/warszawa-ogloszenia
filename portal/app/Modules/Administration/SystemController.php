<?php

namespace App\Modules\Administration;

use App\Modules\Core\PortalInstallation;
use App\Modules\Listings\ListingTransfer;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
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

    public function audit(Request $request, AuditProjection $audit): View
    {
        $filters = $audit->filters($request);
        /** @var User $actor */
        $actor = $request->user();
        $rows = $audit->page($actor, $filters);
        $next = count($rows) > 25;
        $rows = array_slice($rows, 0, 25);
        $cursor = $next ? AuditProjection::cursor($rows[24]) : [];
        $filters = array_diff_key($filters, array_flip(['cursor_time', 'cursor_source', 'cursor_id']));

        return view('admin.audit', compact('rows', 'cursor', 'filters'));
    }

    public function settings(): View
    {
        return view('admin.settings', ['state' => PortalInstallation::state()]);
    }

    public function auditExport(Request $request, AuditProjection $audit): StreamedResponse
    {
        $filters = array_diff_key($audit->filters($request), array_flip(['cursor_time', 'cursor_source', 'cursor_id']));
        /** @var User $actor */
        $actor = $request->user();
        AdminAudit::record($actor, 'audit.export', 'audit', 'local', ['max_rows' => 10000, 'module' => $filters['module'] ?? null]);

        return response()->streamDownload(static function () use ($audit, $actor, $filters): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                return;
            }
            fputcsv($stream, ['Czas UTC', 'Moduł', 'Źródło', 'ID zdarzenia', 'Korelacja', 'Operator ID', 'Operacja', 'Typ', 'Rekord', 'Pola', 'Uzasadnienie', 'Wynik'], ';', escape: '');
            $filters['snapshot_until'] = now()->addMicrosecond();
            for ($offset = 0, $cursor = []; $offset < 10_000; $offset += 200) {
                $page = $audit->page($actor, $filters + $cursor, 200);
                foreach ($page as $row) {
                    $fields = [$row->occurred_at, $row->module, $row->source, $row->event_id, $row->correlation,
                        $row->actor_id, $row->operation, $row->object_type, $row->object_key, $row->fields, $row->reason, $row->result];
                    fputcsv($stream, array_map(ListingTransfer::csvCell(...), $fields), ';', escape: '');
                }
                if (count($page) < 200) {
                    break;
                }
                $cursor = AuditProjection::cursor($page[199]);
            }
            fclose($stream);
        }, 'audyt-panelu.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
