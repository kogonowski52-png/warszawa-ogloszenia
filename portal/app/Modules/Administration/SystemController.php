<?php

namespace App\Modules\Administration;

use App\Modules\Listings\Listing;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

final class SystemController
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'activeUsers' => DB::table('users')->where('status', 'active')->count(),
            'publishedCount' => Listing::publicCatalog()->count(),
            'queueCount' => DB::table('jobs')->count(),
            'auditCount' => DB::table('audit_events')->count() + DB::table('account_events')->count(),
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
