<?php

use App\Modules\Finance\Finance;
use App\Modules\Finance\Reports;
use App\Modules\Monetization\FinancialRollups;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! config('portal.demo') || config('database.connections.mysql.database') !== 'wu14_warszawa'
    || Finance::mode() !== 'DISABLED' || config('adsense.live_approved')) {
    fwrite(STDERR, "Potrzebna jest wydzielona baza podglądu Warszawy z wyłączonymi integracjami.\n");
    exit(1);
}
try {
    DB::transaction(static function (): void {
        $user = DB::table('users')->where('email', 'wystawca@warszawa.preview.test')->firstOrFail(['id']);
        $metadata = Finance::seal(['synthetic' => true]);
        foreach (range(1, 6) as $index) {
            $number = 'DEMO-14-'.$index;
            if (DB::table('finance_orders')->where('number', $number)->exists()) {
                continue;
            }
            $paid = now()->subDays($index);
            $gross = 1230 * $index;
            $order = DB::table('finance_orders')->insertGetId([
                'public_id' => (string) Str::ulid(), 'number' => $number, 'user_id' => $user->id,
                'checkout_key' => (string) Str::uuid(), 'checkout_hash' => hash('sha256', $number),
                'mode' => 'AUTOMATED_TEST', 'status' => 'fulfilled', 'delivery_status' => 'done',
                'net' => 1000 * $index, 'tax' => 230 * $index, 'gross' => $gross, 'discount' => 0, 'buyer_cipher' => $metadata,
                'seller_cipher' => $metadata, 'terms' => '{}', 'created_at' => $paid,
                'expires_at' => $paid->copy()->addHour(), 'paid_at' => $paid,
            ]);
            $payment = DB::table('finance_payments')->insertGetId([
                'reference' => (string) Str::ulid(), 'order_id' => $order, 'provider' => 'test', 'merchant' => 'demo-14',
                'mode' => 'AUTOMATED_TEST', 'remote_id' => $number, 'state' => 'captured', 'gross' => $gross,
                'currency' => 'PLN', 'created_at' => $paid, 'captured_at' => $paid,
            ]);
            DB::table('finance_orders')->where('id', $order)->update(['captured_payment_id' => $payment]);
            FinancialRollups::mark('AUTOMATED_TEST', Reports::localDate($paid));
        }
    });
    FinancialRollups::rebuild('AUTOMATED_TEST');
    $rollups = app(FinancialRollups::class);
    while ($rollups->step('AUTOMATED_TEST')) {
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Nie udało się przygotować finansów demonstracyjnych · '.$error::class.PHP_EOL);
    exit(1);
}
