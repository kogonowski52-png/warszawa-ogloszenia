<?php

namespace App\Modules\System;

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

    public function handle(): int
    {
        if (PHP_SAPI !== 'cli' || ! function_exists('pcntl_alarm') || ! function_exists('pcntl_signal') || ! function_exists('pcntl_async_signals')) {
            $this->error('Kolejka wymaga PHP CLI z obsługą limitu czasu PCNTL.');

            return self::FAILURE;
        }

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

        try {
            DB::table('sessions')->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->timestamp)->limit(200)->delete();
            DB::table('account_tokens')->where('expires_at', '<', now())->limit(200)->delete();
            DB::table('account_events')->where('occurred_at', '<', now()->subDays((int) config('accounts.security_retention_days')))->limit(200)->delete();
            if ($this->option('probe')) {
                Queue::connection('database')->push(new RecordQueueProbe(intdiv(now()->timestamp, 300)), '', 'portal-system');
            }

            return $this->call('queue:work', [
                'connection' => 'database',
                '--queue' => 'portal-system,default',
                '--stop-when-empty' => true,
                '--max-jobs' => 12,
                '--max-time' => 25,
                '--timeout' => 8,
                '--sleep' => 0,
                '--tries' => 2,
            ]);
        } finally {
            $lock->release();
        }
    }
}
