<?php

namespace App\Modules\Companies;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use Illuminate\Support\Facades\DB;

final class CompanyMaintenance
{
    public function __construct(private CompanyMetrics $metrics, private Notify $notify, private CompanyImages $images) {}

    public function tick(int|float $deadline): void
    {
        $this->metrics->tick($deadline);
        foreach (DB::table('company_favorite_updates')->orderBy('published_at')->limit(3)->pluck('company_id') as $id) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(function () use ($id): void {
                $site = DB::table('company_sites')->where('id', $id)->lockForUpdate()->first(['id', 'state', 'public_id', 'name']);
                $batch = DB::table('company_favorite_updates')->where('company_id', $id)->lockForUpdate()->first();
                if ($batch === null) {
                    return;
                }
                $watchers = $site?->state !== 'published' ? collect() : DB::table('company_favorites as f')->join('users as u', 'u.id', '=', 'f.user_id')
                    ->where('f.company_id', $id)->where('f.user_id', '>', $batch->last_user_id)->where('f.created_at', '<=', $batch->published_at)
                    ->where('u.status', 'active')->whereNotNull('u.email_verified_at')->orderBy('f.user_id')->limit(20)->pluck('f.user_id');
                foreach ($watchers as $user) {
                    $this->notify->record($user, NotificationType::CompanyUpdate, "company-update:$id:{$batch->revision}", $site->public_id, $site->name);
                }
                $scope = DB::table('company_favorite_updates')->where('company_id', $id);
                if ($watchers->count() < 20) {
                    $scope->delete();
                } else {
                    $scope->update(['last_user_id' => $watchers->last()]);
                }
            }, 3);
        }
        if (hrtime(true) >= $deadline) {
            return;
        }

        $time = now();
        DB::table('company_cases')->where('state', 'approved')->where('expires_at', '<=', $time)->limit(100)->update(['state' => 'expired']);
        DB::table('company_cases')->where('updated_at', '<', $time->copy()->subDays(CompanyData::options()['case_days']))
            ->whereIn('state', ['approved', 'rejected', 'revoked', 'expired'])->where('note', '<>', 'Opis sprawy zanonimizowano.')
            ->limit(100)->update(['note' => 'Opis sprawy zanonimizowano.', 'owner_note' => null, 'decision' => null]);
        DB::table('company_invites')->where('expires_at', '<', $time->copy()->subDays(90))->limit(80)->delete();
        DB::table('company_review_history')->where('created_at', '<', $time->copy()->subYear())->limit(100)->delete();

        $assets = DB::table('company_assets')->whereNotNull('removed_at')->whereNull('published_at')
            ->where('removed_at', '<', $time->copy()->subDay())->limit(16)->get(['id', 'file_key']);
        foreach ($assets as $file) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $this->images->removeFile($file->file_key);
            DB::table('company_assets')->where('id', $file->id)->whereNull('published_at')->whereNotNull('removed_at')->delete();
        }
    }
}
