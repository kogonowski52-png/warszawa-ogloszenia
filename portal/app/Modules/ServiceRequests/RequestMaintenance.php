<?php

namespace App\Modules\ServiceRequests;

use Illuminate\Support\Facades\DB;

final class RequestMaintenance
{
    public function __construct(private RequestMatching $matching, private RequestAwards $awards, private LeadAccess $leads) {}

    public function tick(int $deadline): void
    {
        $this->matching->tick(min($deadline, hrtime(true) + 2_500_000_000));
        foreach (DB::table('service_requests')->where('state', 'active')->where('closes_at', '<=', now())->limit(25)->pluck('id') as $id) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(static function () use ($id): void {
                $job = DB::table('service_requests')->where('id', $id)->lockForUpdate()->first();
                if ($job && $job->state === 'active' && ! RequestData::accepts($job)) {
                    RequestData::update($id, ['state' => 'expired']);
                    DB::table('request_match_work')->where('request_id', $id)->delete();
                    RequestData::event($job, null, 'expired', 'expired');
                }
            }, 3);
        }
        foreach (DB::table('request_awards')->whereNull('acknowledged_at')->whereNull('cancelled_at')->where('confirm_by', '<=', now())
            ->limit(20)->get(['id', 'request_id']) as $row) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(function () use ($row): void {
                $job = DB::table('service_requests')->where('id', $row->request_id)->lockForUpdate()->first();
                $award = DB::table('request_awards')->where('id', $row->id)->first();
                if ($job?->state === 'selected' && $job->active_award_id === $row->id && $award !== null && ! $award->acknowledged_at) {
                    $this->awards->reopen($job, $award, null, 'timed_out');
                }
            }, 3);
        }
        if (hrtime(true) >= $deadline) {
            return;
        }
        DB::table('request_offers')->whereIn('state', RequestOffers::OPEN)->where('valid_until', '<=', now())->limit(50)
            ->update(['state' => 'expired', 'updated_at' => now()]);
        foreach (DB::table('lead_access')->where('state', 'reserved')->where('expires_at', '<=', now())->limit(15)->get() as $row) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(function () use ($row): void {
                DB::table('service_requests')->where('id', $row->request_id)->lockForUpdate()->first();
                DB::table('company_sites')->where('id', $row->company_id)->lockForUpdate()->first();
                $access = DB::table('lead_access')->where('id', $row->id)->lockForUpdate()->first();
                if ($access?->state === 'reserved' && $access->expires_at <= now()->toDateTimeString()) {
                    $this->leads->release($access);
                }
            }, 3);
        }
        foreach (DB::table('service_requests')->whereNull('owner_id')->whereNull('guest_owner_id')->where('updated_at', '<', now()->subDays(7))->limit(12)->pluck('id') as $id) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $keys = DB::transaction(static function () use ($id): array {
                $query = DB::table('service_requests')->where('id', $id)->whereNull('owner_id')->whereNull('guest_owner_id')->where('updated_at', '<', now()->subDays(7));
                if (! (clone $query)->lockForUpdate()->first()) {
                    return [];
                }
                $keys = DB::table('request_images')->where('request_id', $id)->pluck('file_key')->all();
                $query->delete();

                return $keys;
            }, 3);
            foreach ($keys as $key) {
                RequestImages::removeFiles($key);
            }
        }
        foreach (DB::table('request_images')->whereNull('public_position')->where('removed_at', '<', now()->subDay())
            ->limit(30)->get(['id', 'file_key']) as $image) {
            RequestImages::removeFiles($image->file_key);
            DB::table('request_images')->where('id', $image->id)->delete();
        }
        if (hrtime(true) < $deadline) {
            RequestImages::cleanOrphans(min($deadline, hrtime(true) + 120_000_000));
        }
    }
}
