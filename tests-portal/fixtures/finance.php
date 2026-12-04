<?php

use App\Modules\Finance\Finance;
use App\Modules\Finance\InvoiceXml;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$private = '/var/www/warszawa-private';
require $private.'/vendor/autoload.php';
$app = require $private.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || Finance::mode() !== 'AUTOMATED_TEST' || config('database.connections.mysql.database') !== 'wu_finance_ui') {
    exit(1);
}

$command = $argv[1] ?? '';
if ($command === 'state') {
    $sale = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
    $payment = DB::table('finance_payments')->where('order_id', $sale->id)->firstOrFail();
    $items = DB::table('finance_items')->where('order_id', $sale->id)->pluck('id');
    $document = DB::table('finance_documents')->where(['order_id' => $sale->id, 'kind' => 'invoice'])->first();
    $result = ['reference' => $payment->reference, 'remote_id' => $payment->remote_id, 'gross' => $payment->gross, 'currency' => $payment->currency,
        'status' => $sale->status, 'payment' => $payment->state, 'reserved' => $sale->reserved_refund, 'refunded' => $sale->refunded,
        'document' => $document?->public_id,
        'events' => DB::table('finance_payment_events')->where('payment_id', $payment->id)->count(),
        'listing_grants' => DB::table('listing_publication_grants')->whereIn('finance_item_id', $items)->count(),
        'credits' => DB::table('lead_grants')->whereIn('finance_item_id', $items)->sum('available'),
        'invoices' => DB::table('finance_documents')->where(['order_id' => $sale->id, 'kind' => 'invoice'])->count(),
        'corrections' => DB::table('finance_documents')->where(['order_id' => $sale->id, 'kind' => 'correction'])->count()];
    if ($document && ($argv[3] ?? '') === 'xml') {
        $result['xml'] = app(InvoiceXml::class)->generate($document);
    }
    echo Finance::json($result);
    exit;
}
if (in_array($command, ['suspend', 'resume'], true)) {
    $site = DB::table('company_sites')->where('public_id', $argv[2])->firstOrFail();
    DB::table('company_sites')->where('id', $site->id)->update(['state' => $command === 'suspend' ? 'suspended' : 'published']);
    if ($command === 'resume') {
        DB::table('finance_work')->where('kind', 'fulfil')->whereIn('entity_id',
            DB::table('finance_orders')->where('company_id', $site->id)->select('id'))
            ->where('status', 'queued')->update(['run_at' => now()]);
    }
    exit;
}
if ($command !== 'seed' || DB::table('users')->exists()) {
    exit(1);
}
$buyer = static function (string $name, string $email, string $role): User {
    $admin = $role === 'administrator';
    $user = User::forceCreate(['name' => $name, 'email' => $email.'@example.test', 'password' => Str::random(36),
        'account_type' => $role === 'firma' ? 'company' : 'private',
        'email_verified_at' => now(), 'two_factor_secret' => $admin ? app(Totp::class)->secret() : null]);
    $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

    return $user;
};
$cookie = static function (User $actor) use ($app): array {
    Auth::forgetGuards();
    $store = $app->make('session')->driver();
    $store->setId(Str::random(40));
    $store->start();
    Auth::login($actor);
    $store->put(['identity.version' => $actor->auth_version, 'identity.factor' => (bool) $actor->two_factor_secret,
        'identity.confirmed' => time(), 'identity.admin_last' => time()]);
    $store->save();
    $encrypter = $app->make('encrypter');
    $prefix = CookieValuePrefix::create($store->getName(), $encrypter->getKey());

    return ['name' => $store->getName(), 'value' => $encrypter->encrypt($prefix.$store->getId(), false)];
};
$admin = $buyer('Administrator Finansów', 'finance-admin', 'administrator');
$owner = $buyer('Alicja Zawadzka', 'finance-buyer', 'prywatny');
$companyOwner = $buyer('Ewa Nowicka', 'finance-company', 'firma');
$other = $buyer('Konto kontrolne', 'finance-other', 'prywatny');
$category = DB::table('categories')->where('slug', 'elektrycy')->value('id');
DB::table('category_listing_rules')->updateOrInsert(['category_id' => $category], ['policy' => '{"fee_grosze":800}', 'definitions' => '[]']);
$listings = [];
foreach (['Przegląd instalacji elektrycznej', 'Montaż oświetlenia na Mokotowie', 'Wymiana rozdzielnicy na Woli'] as $title) {
    $listing = Listing::forceCreate(['owner_id' => $owner->id, 'public_id' => (string) Str::ulid(), 'category_id' => $category,
        'title' => $title, 'description' => '', 'kind' => 'service', 'status' => 'awaiting_payment',
        'draft_data' => ['category_id' => $category, 'kind' => 'service', 'title' => $title], 'progress' => 9]);
    $listings[] = $listing->public_id;
}
$site = (string) Str::ulid();
DB::table('company_sites')->insert(['public_id' => $site, 'owner_id' => $companyOwner->id, 'nip' => '9918002307',
    'registry' => '{}', 'slug' => 'pracownia-mokotow', 'name' => 'Pracownia Mokotów', 'state' => 'published',
    'draft_data' => '{}', 'public_data' => '{}', 'search_text' => 'pracownia', 'category_id' => $category,
    'created_at' => now(), 'updated_at' => now()]);
DB::table('finance_sellers')->insert(['effective_at' => now()->subDay(), 'created_by' => $admin->id, 'approved_by' => $admin->id,
    'approved_at' => now(), 'profile_cipher' => Finance::seal([
        'environment' => 'AUTOMATED_TEST', 'name' => 'Warszawa Usługi · dane testowe', 'nip' => '9999999999',
        'line' => 'Przykładowa 10', 'postal' => '00-010', 'city' => 'Warszawa', 'vat' => 'active', 'invoice' => 'both', 'ksef' => 'company',
        'bank' => str_repeat('0', 26), 'contact' => 'billing@example.test', 'terms_version' => 'test-1',
        'terms_url' => Finance::outboundUrl('finance.shop'),
    ])]);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
foreach (['publication' => 1230, 'company-premium-30' => 4900, 'lead-answers-10' => 2450, 'lead-contacts-10' => 5900] as $sku => $gross) {
    $id = DB::table('finance_products')->where('sku', $sku)->value('id');
    DB::table('finance_products')->where('id', $id)->update(['state' => 'active']);
    DB::table('finance_prices')->insert(['product_id' => $id, 'tax_id' => $tax, 'gross' => $gross, 'starts_at' => now()->subDay()]);
}
DB::table('finance_coupons')->insert(['code' => 'WARSZAWA10', 'kind' => 'percent', 'value' => 1000, 'scope' => '{}',
    'max_uses' => 100, 'per_user' => 1, 'starts_at' => now()->subHour(), 'ends_at' => now()->addMonth()]);
echo Finance::json(['admin' => $cookie($admin), 'buyer' => $cookie($owner), 'company' => $cookie($companyOwner),
    'other' => $cookie($other), 'listings' => $listings, 'site' => $site]);
