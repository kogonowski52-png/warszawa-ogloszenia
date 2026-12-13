<?php

namespace App\Modules\Administration;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function queues(): View
    {
        return view('admin.queues', [
            'queueCount' => DB::table('jobs')->count(),
            'failedCount' => DB::table('failed_jobs')->count(),
        ]);
    }

    public function audit(): View
    {
        return view('admin.audit', [
            'events' => DB::table('audit_events')->select(['kind', 'occurred_at'])->orderByDesc('id')->simplePaginate(25),
            'accountEvents' => DB::table('account_events')
                ->leftJoin('users as actor', 'actor.id', '=', 'account_events.actor_id')
                ->leftJoin('users as subject', 'subject.id', '=', 'account_events.subject_id')
                ->select('account_events.kind', 'account_events.details', 'account_events.occurred_at', 'actor.name as operator', 'subject.name as account')
                ->orderByDesc('account_events.id')->simplePaginate(25, pageName: 'konta'),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings');
    }
}
