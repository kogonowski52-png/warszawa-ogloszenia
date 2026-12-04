<?php

use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Finance;
use App\Modules\Finance\Refunds;
use App\Modules\Finance\Reports;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Monetization\Credits;
use App\Modules\Monetization\FinancialRollups;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

$private = '/var/www/warszawa-private';
require $private.'/vendor/autoload.php';
$app = require $private.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || Finance::mode() !== 'AUTOMATED_TEST' || config('database.connections.mysql.database') !== 'wu_finance_ui') {
    exit(1);
}

$owner = User::query()->where('email', 'finance-buyer@example.test')->firstOrFail();
$companyOwner = User::query()->where('email', 'finance-company@example.test')->firstOrFail();
$admin = User::query()->where('email', 'finance-admin@example.test')->firstOrFail();
$location = DB::table('locations')->where('slug', 'mokotow')->value('id');
$category = DB::table('categories')->where('slug', 'uslugi')->value('id');

$draft = static function (string $title, string $status = 'awaiting_payment') use ($category, $location, $owner): Listing {
    return Listing::forceCreate([
        'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $category, 'location_id' => $location, 'kind' => 'service',
        'title' => $title, 'description' => '', 'status' => $status, 'progress' => 9, 'edit_version' => 1,
        'draft_data' => [
            'category_id' => $category, 'location_id' => $location, 'kind' => 'service', 'title' => $title,
            'description' => 'Renowacja drewnianych mebli. Wycena po obejrzeniu mebli i ustaleniu zakresu prac.',
            'price_mode' => 'range', 'price_grosze' => 30000, 'price_to_grosze' => 65000,
            'visibility' => 'public', 'parameters' => ['service_type' => 'Renowacja stolarska'], 'variant' => 'standard',
        ],
    ]);
};
$site = DB::table('company_sites')->where('slug', 'stolarnia-nad-wisla')->first();
$command = $argv[1] ?? '';
switch ($command) {
    case 'seed':
        if ($site || DB::table('mon_promotions')->exists()) {
            exit(1);
        }
        $tax = DB::table('finance_tax_rates')->where('code', '23')->value('id');
        $prices = [
            'renewal' => 1230, 'listing-highlight-7d' => 999, 'listing-combo-1d' => 699, 'listing-bump-1d' => 499,
            'listing-category-7d' => 2499, 'listing-home-7d' => 4999, 'listings-personal-5' => 2499, 'listings-category-10' => 3999,
            'listings-company-50' => 12900, 'plan-premium-30d' => 4900, 'plan-business-30d' => 9900, 'plan-business-3m' => 26900,
            'plan-pro-12m' => 199000, 'company-directory-7d' => 2999, 'company-service-7d' => 1999,
            'bundle-start' => 7999, 'bundle-firma' => 16900, 'bundle-wykonawca' => 14900, 'lead-answer-25' => 6999,
        ];
        foreach ($prices as $sku => $gross) {
            $id = DB::table('finance_products')->where('sku', $sku)->value('id');
            DB::table('finance_products')->where('id', $id)->update(['state' => 'active']);
            DB::table('finance_prices')->insert(['product_id' => $id, 'tax_id' => $tax, 'gross' => $gross, 'starts_at' => now()->subDay()]);
        }
        DB::table('category_listing_rules')->updateOrInsert(['category_id' => $category],
            ['policy' => '{"fee_grosze":800,"allowed":["service"]}', 'definitions' => '[]']);
        $paid = $draft('Renowacja komód z odbiorem');
        $a = $draft('Naprawa drewnianego stołu', 'approved');
        $b = $draft('Renowacja krzeseł warszawskich', 'approved');
        Listing::query()->whereIn('id', [$a->id, $b->id])->update(['moderation_status' => 'approved']);
        $public = Listing::forceCreate(['public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $category, 'location_id' => $location, 'kind' => 'service',
            'title' => 'Renowacja mebli na Mokotowie', 'slug' => 'renowacja-mebli-na-mokotowie', 'status' => 'published',
            'published_at' => now()->subDays(3), 'expires_at' => now()->addDays(30), 'price_grosze' => 30000, 'price_mode' => 'fixed',
            'moderation_status' => 'approved', 'description' => 'Odnowimy klasyczne drewniane meble. Odbiór i termin ustalimy po rozmowie.']);
        $id = DB::table('company_sites')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_id' => $companyOwner->id,
            'nip' => '1234567802', 'name' => 'Stolarnia nad Wisłą', 'slug' => 'stolarnia-nad-wisla', 'state' => 'published',
            'category_id' => $category, 'location_id' => $location, 'registry' => '{}', 'draft_data' => '{}',
            'public_data' => Finance::json(['tagline' => 'Renowacja i stolarka w Warszawie']), 'search_text' => 'renowacja stolarnia',
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('company_topics')->insert(['company_id' => $id, 'category_id' => $category]);
        DB::table('company_entries')->insert(['company_id' => $id,'public_id' => (string) Str::ulid(), 'kind' => 'service',
            'title' => 'Renowacja drewnianej komody', 'draft_data' => '{}', 'public_data' => '{"title":"Renowacja drewnianej komody","description":"Indywidualna wycena w Warszawie."}',
            'created_at' => now(), 'updated_at' => now()]);
        $site = DB::table('company_sites')->where('id', $id)->firstOrFail();
        echo Finance::json(['paid' => $paid->public_id, 'public' => $public->public_id, 'public_url' => $public->url(),
            'company' => $site->public_id, 'owner' => $owner->public_id, 'race' => [$a->public_id, $b->public_id], 'category' => $category]);
        break;
    case 'sale':
        $sale = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
        $items = DB::table('finance_items')->where('order_id', $sale->id)->pluck('id');
        echo Finance::json(['status' => $sale->status,
            'packs' => DB::table('mon_credits')->whereIn('finance_item_id', $items)->get(['kind','total','remaining','revoked_at'])->all(),
            'promos' => DB::table('mon_promotions')->whereIn('finance_item_id', $items)->get(['id','state','starts_at','ends_at'])->all(),
            'terms' => DB::table('company_grants')->whereIn('finance_item_id', $items)->get(['id','starts_at','ends_at','tier'])->all(),
            'documents' => DB::table('finance_documents')->where('order_id', $sale->id)->whereIn('kind', ['invoice','correction'])
                ->get(['kind','net','tax','gross'])->all(),
        ]);
        break;
    case 'listing':
        $listing = Listing::query()->where('public_id', $argv[2])->firstOrFail();
        echo Finance::json(['status' => $listing->status, 'published' => $listing->published_at?->toDateTimeString(),
            'cycles' => DB::table('listing_publications')->where('listing_id', $listing->id)->count(),
            'grant' => DB::table('listing_publication_grants')->where('listing_id', $listing->id)->whereNull('consumed_at')->count(),
            'review_url' => route('admin.listings.show', $listing->public_id)]);
        break;
    case 'expire-promotion':
        $order = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
        DB::table('mon_promotions')->whereIn('finance_item_id', DB::table('finance_items')->where('order_id', $order->id)->select('id'))
            ->update(['starts_at' => now()->subDays(8), 'ends_at' => now()->subSecond(), 'next_check_at' => now()->subSecond()]);
        break;
    case 'fixture-company-tier':
        echo Finance::json(['tier' => CompanyPlans::active($site->id)['code'], 'entries' => DB::table('company_entries')->where('company_id', $site->id)->count(),
            'terms' => DB::table('company_grants')->where('company_id', $site->id)->whereNull('revoked_at')->count(),
            'orders' => DB::table('finance_orders')->where('company_id', $site->id)->count(),
            'cancelled' => (bool) DB::table('mon_subscription_preferences')->where('company_id', $site->id)->whereNotNull('cancelled_at')->exists()]);
        break;
    case 'expire-premium':
        DB::table('company_grants')->where(['company_id' => $site->id, 'tier' => 'premium'])
            ->update(['starts_at' => now()->subDays(30), 'ends_at' => now()->subSecond()]);
        break;
    case 'race':
        $listings = Listing::query()->whereIn('public_id', array_slice($argv, 2))->pluck('public_id')->all();
        Listing::query()->whereIn('public_id', $listings)->update(['owner_id' => $site->owner_id, 'company_site_id' => $site->id]);
        $credit = Credits::grant('fixture:last-unit', null, $site->owner_id, $site->id, $category, 'publication', 1, 7);
        $employees = [];
        foreach (['finance-other@example.test', 'finance-buyer@example.test'] as $email) {
            $employee = User::query()->where('email', $email)->firstOrFail();
            DB::table('company_members')->insert(['company_id' => $site->id, 'user_id' => $employee->id, 'role' => 'employee', 'joined_at' => now()]);
            $employees[] = $employee->id;
        }
        DB::disconnect();
        $children = [];
        foreach ($listings as $index => $id) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                try {
                    app(ListingLifecycle::class)->publishForCompany($site->public_id, $id, User::query()->findOrFail($employees[$index]));
                    exit(0);
                } catch (ValidationException) {
                    exit(2);
                }
            }
            if ($pid < 0) {
                throw new RuntimeException('Nie uruchomiono drugiego procesu PHP.');
            }
            $children[] = $pid;
        }
        $statuses = [];
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $statuses[] = pcntl_wexitstatus($status);
        }
        sort($statuses);
        echo Finance::json(['results' => $statuses, 'used' => DB::table('mon_credit_uses')->where('credit_id', $credit)->count(),
            'remaining' => DB::table('mon_credits')->where('id', $credit)->value('remaining')]);
        break;
    case 'refund':
        $order = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
        $id = app(Refunds::class)->request($owner, $order->id, $order->gross, (string) Str::uuid(), 'Pełny zwrot syntetycznego pakietu');
        app(Refunds::class)->decide($admin, $id->id, true);
        break;
    case 'rollup':
        $day = Reports::localDate(now()->toDateTimeString());
        [$from, $to] = FinancialRollups::bounds($day);
        FinancialRollups::rebuild('AUTOMATED_TEST');
        while (app(FinancialRollups::class)->step('AUTOMATED_TEST')) {
        }
        $source = app(Reports::class)->sourceSummary('AUTOMATED_TEST', $from, $to);
        $cached = app(Reports::class)->summary('AUTOMATED_TEST', $from, $to);
        echo Finance::json(['basis' => $cached['basis'], 'gross' => $cached['sales']->gross, 'source' => $source['sales']->gross,
            'verified' => FinancialRollups::verifyDay('AUTOMATED_TEST', $day)]);
        break;
    case 'expire-manual':
        DB::table('mon_credits')->where('authority_id', $owner->id)->where('source_key', 'like', 'admin:%')
            ->update(['starts_at' => now()->subDays(2), 'expires_at' => now()->subSecond()]);
        echo Finance::json(['available' => Credits::wallet($owner->id, 'publication')->where('source_key', 'like', 'admin:%')->exists()]);
        break;
    default:
        exit(1);
}
