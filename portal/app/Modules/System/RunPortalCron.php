<?php

namespace App\Modules\System;

use App\Modules\Administration\DashboardTotals;
use App\Modules\Advertising\AdReports;
use App\Modules\Cms\CmsComments;
use App\Modules\Cms\CmsFeeds;
use App\Modules\Cms\CmsNewsletterWork;
use App\Modules\Cms\CmsWorkflow;
use App\Modules\Companies\CompanyMaintenance;
use App\Modules\Core\PortalInstallation;
use App\Modules\Finance\FinanceWork;
use App\Modules\GuestPublications\GuestMaintenance;
use App\Modules\Listings\AdminListingChanges;
use App\Modules\Listings\ListingMaintenance;
use App\Modules\Messaging\CommunicationRetention;
use App\Modules\Monetization\FinancialRollups;
use App\Modules\Monetization\PromotionAnalytics;
use App\Modules\Monetization\Promotions;
use App\Modules\Monetization\Referrals;
use App\Modules\Monetization\Subscriptions;
use App\Modules\Notifications\ListingNotices;
use App\Modules\Notifications\NotificationMailWork;
use App\Modules\Notifications\PortalAnnouncements;
use App\Modules\Search\SavedSearchAlerts;
use App\Modules\Search\SearchIndex;
use App\Modules\Search\SearchMetrics;
use App\Modules\Security\AbuseSignals;
use App\Modules\ServiceRequests\RequestMaintenance;
use App\Modules\Support\Tickets;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class RunPortalCron extends Command
{
    public const LEASE = 'portal-cron';

    protected $signature = 'portal:cron {--probe : Add one control job for the current five-minute window}';

    protected $description = 'Run a bounded batch of database queue jobs';

    public function handle(ListingMaintenance $listings): int
    {
        if (PHP_SAPI !== 'cli') {
            $this->error('Harmonogram działa w PHP CLI.');

            return self::FAILURE;
        }
        PortalInstallation::state();

        $store = Cache::store('database')->getStore();
        if (! $store instanceof LockProvider) {
            $this->error('Brak obsługi dzierżawy kolejki w bazie.');

            return self::FAILURE;
        }
        $lock = $store->lock(self::LEASE, 60);
        if (! $lock->get()) {
            $this->info('Przetwarzanie trwa w innym procesie.');

            return self::SUCCESS;
        }

        $supportsSignals = function_exists('pcntl_alarm') && function_exists('pcntl_signal') && function_exists('pcntl_async_signals');
        $deadline = hrtime(true) + 15_000_000_000;
        $run = null;
        $result = self::FAILURE;
        try {
            DB::statement('SET SESSION innodb_lock_wait_timeout = 3');
            DB::table('admin_cron_runs')->where('status', 'running')->where('started_at', '<', now()->subMinutes(2))
                ->limit(20)->update(['status' => 'failed']);
            DB::table('admin_cron_runs')->where('started_at', '<', now()->subDays(30))->orderBy('id')->limit(288)->delete();
            $run = DB::table('admin_cron_runs')->insertGetId(['started_at' => now(), 'status' => 'running', 'php_version' => PHP_VERSION]);
            app(QueueHistory::class)->maintenance(min($deadline, hrtime(true) + 850_000_000));
            app(AbuseSignals::class)->prune();
            Tickets::prunePending();
            AdminListingChanges::prune();
            $listings->tick($deadline);
            if (hrtime(true) < $deadline) {
                app(FinanceWork::class)->tick($deadline, 4);
                Promotions::tick(min($deadline, hrtime(true) + 1_800_000_000));
                app(AdReports::class)->tick(min($deadline, hrtime(true) + 1_500_000_000));
            }
            if (hrtime(true) < $deadline) {
                Subscriptions::remind(12);
                Subscriptions::notifyBoundaries(6);
                Referrals::settle(8);
                PromotionAnalytics::prune();
                app(FinancialRollups::class)->tick(min($deadline, hrtime(true) + 2_800_000_000));
            }
            if (hrtime(true) < $deadline) {
                app(ListingNotices::class)->tick($deadline);
                app(PortalAnnouncements::class)->tick($deadline);
                app(NotificationMailWork::class)->tick($deadline, $supportsSignals ? 8 : 1);
            }
            if (hrtime(true) < $deadline) {
                app(SearchIndex::class)->tick();
                app(SavedSearchAlerts::class)->tick($deadline);
                app(SearchMetrics::class)->prune();
            }
            if (hrtime(true) < $deadline) {
                app(CommunicationRetention::class)->tick($deadline);
            }
            if (hrtime(true) < $deadline) {
                app(CompanyMaintenance::class)->tick($deadline);
            }
            if (hrtime(true) < $deadline) {
                app(RequestMaintenance::class)->tick($deadline);
            }
            if (hrtime(true) < $deadline) {
                app(GuestMaintenance::class)->tick(min($deadline, hrtime(true) + 850_000_000));
            }
            if (hrtime(true) < $deadline) {
                app(DashboardTotals::class)->tick(min($deadline, hrtime(true) + 850_000_000));
            }
            if (hrtime(true) < $deadline) {
                app(CmsWorkflow::class)->tick(min($deadline, hrtime(true) + 1_000_000_000));
                app(CmsNewsletterWork::class)->tick($deadline);
            }
            if (hrtime(true) < $deadline) {
                app(CmsNewsletterWork::class)->prune();
                app(CmsComments::class)->prune();
                app(CmsFeeds::class)->tick($deadline);
            }
            DB::table('sessions')->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->timestamp)->limit(200)->delete();
            DB::table('account_tokens')->where('expires_at', '<', now())->limit(200)->delete();
            DB::table('account_events')->where('occurred_at', '<', now()->subDays((int) config('accounts.security_retention_days')))->limit(200)->delete();
            if ($this->option('probe')) {
                Queue::connection('database')->push(new RecordQueueProbe(intdiv(now()->timestamp, 300)), '', 'portal-system');
            }

            if (hrtime(true) >= $deadline && ! $this->option('probe')) {
                return $result = self::SUCCESS;
            }

            if (! $supportsSignals) {
                // Without PCNTL the individual transport supplies its I/O timeout.
                set_time_limit(10);

                return $result = $this->call('queue:work', ['connection' => 'database', '--queue' => 'portal-system,default,portal-newsletter', '--once' => true, '--timeout' => 8, '--sleep' => 0, '--tries' => 2]);
            }

            return $result = $this->call('queue:work', [
                'connection' => 'database',
                '--queue' => 'portal-system,default,portal-newsletter',
                '--stop-when-empty' => true,
                '--max-jobs' => 12,
                '--max-time' => 25,
                '--timeout' => 8,
                '--sleep' => 0,
                '--tries' => 2,
            ]);
        } finally {
            try {
                if ($run !== null) {
                    DB::table('admin_cron_runs')->where('id', $run)->update([
                        'status' => $result === self::SUCCESS ? 'success' : 'failed', 'finished_at' => now(),
                    ]);
                }
            } finally {
                $lock->release();
            }
        }
    }
}
