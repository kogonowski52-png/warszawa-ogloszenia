<?php

namespace App\Modules\Administration;

use App\Modules\Advertising\AdSense\Settings;
use App\Modules\Finance\Finance;
use App\Modules\Identity\GoogleController;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class HostingStatus
{
    public function __invoke(): View
    {
        $snapshot = Cache::remember('admin.hosting.status', 120, fn (): array => $this->measure());

        return view('admin.diagnostics', compact('snapshot'));
    }

    private function measure(): array
    {
        $tables = DB::table('information_schema.TABLES')->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_TYPE', 'BASE TABLE')->select('TABLE_NAME as name')
            ->selectRaw('COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) AS bytes')
            ->orderByDesc('bytes')->get();
        $cron = DB::table('admin_cron_runs')->latest('id')->first(['php_version', 'status', 'started_at']);
        $mail = DB::table('notification_deliveries')->where('updated_at', '>=', now()->subDays(7))
            ->groupBy('state')->selectRaw('state, COUNT(*) AS quantity')->pluck('quantity', 'state');
        $executed = DB::table('migrations')->pluck('migration')->all();
        $migrationFiles = array_map(static fn (string $file): string => basename($file, '.php'), glob(database_path('migrations/*.php')) ?: []);
        $media = [];
        foreach ([
            'Biblioteka portalu' => ['portal_media', 'removed_at'], 'Zdjęcia ogłoszeń' => ['listing_images', 'deleted_at'],
            'Grafiki firm' => ['company_assets', 'removed_at'], 'Zdjęcia zleceń' => ['request_images', 'removed_at'],
        ] as $label => [$table, $removed]) {
            $media[$label] = DB::table($table)->whereNull($removed)->sum('bytes');
        }

        return [
            'runtime' => [
                'PHP HTTP' => PHP_VERSION, 'PHP CRON' => $cron?->php_version, 'Laravel' => app()->version(),
                'MySQL' => DB::selectOne('SELECT VERSION() AS version')->version,
                'Limit pamięci PHP' => ini_get('memory_limit'), 'Limit wykonania żądania (s)' => ini_get('max_execution_time'),
                'Limit pojedynczego pliku' => ini_get('upload_max_filesize'), 'Limit treści żądania' => ini_get('post_max_size'),
                'OPcache' => ! extension_loaded('Zend OPcache') ? 'Brak rozszerzenia' : (filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOL) ? 'Włączony' : 'Wyłączony'),
                'Dostępna przestrzeń konta' => null, 'Limit zasobów konta' => null,
            ],
            'extensions' => collect(['curl', 'exif', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'sodium', 'zip'])
                ->mapWithKeys(static fn (string $extension): array => [$extension => extension_loaded($extension)])->all(),
            'pending' => array_diff($migrationFiles, $executed), 'schema' => count($executed),
            'tables' => $tables->take(25), 'database_bytes' => $tables->sum('bytes'), 'media' => $media,
            'finance_rollup' => DB::table('mon_finance_state')->max('updated_at'),
            'advertising_rollup' => DB::table('ad_rollup_state')->where('id', 1)->value('updated_at'),
            'cron' => $cron, 'queue' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count(),
            'mail' => $mail, 'smtp' => config('mail.default') === 'smtp' && (bool) config('mail.mailers.smtp.host') && (bool) config('mail.from.address'),
            'finance_mode' => Finance::mode(), 'ad_mode' => Settings::get()->mode,
            'cmp' => (bool) config('adsense.cmp_origin'), 'google' => GoogleController::enabled(),
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
