<?php

namespace Tests\Feature;

use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Checkout;
use App\Modules\Finance\Documents;
use App\Modules\Finance\Finance;
use App\Modules\Finance\FinanceWork;
use App\Modules\Finance\InvoiceXml;
use App\Modules\Finance\PaymentFlow;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Providers;
use App\Modules\Finance\Reconciliation;
use App\Modules\Finance\Refunds;
use App\Modules\Finance\Reports;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PublicationRules;
use App\Modules\Monetization\Credits;
use App\Modules\Monetization\FinancialRollups;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\Monetization\Promotions;
use App\Modules\Monetization\Subscriptions;
use App\Modules\Notifications\DeliverNotificationMail;
use App\Modules\Notifications\NotificationMailWork;
use App\Modules\Notifications\NotificationPreferences;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use stdClass;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'only-isolated-finance-test-fixtures-1010';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['finance.mode' => 'AUTOMATED_TEST', 'finance.test_key' => self::KEY]);
    }

    private function account(string $name, string $role = 'prywatny'): User
    {
        $privileged = in_array($role, ['administrator', 'moderator'], true);
        $user = User::forceCreate(['name' => $name, 'email' => Str::slug($name).'@example.test', 'password' => 'Izolowane-testy-10-finanse',
            'account_type' => $role === 'firma' ? 'company' : 'private', 'email_verified_at' => now(),
            'two_factor_secret' => $privileged ? app(Totp::class)->secret() : null]);
        $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

        return $user;
    }

    private function signedIn(User $user, bool $recent = true): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => (bool) $user->two_factor_secret,
            'identity.confirmed' => $recent ? now()->timestamp : 0, 'identity.admin_last' => now()->timestamp]);
    }

    private function configure(User $actor, string $ksef = 'none', string $mode = 'AUTOMATED_TEST'): void
    {
        DB::table('finance_sellers')->insert(['effective_at' => now()->subDay(), 'created_by' => $actor->id, 'approved_by' => $actor->id,
            'approved_at' => now(), 'profile_cipher' => Finance::seal([
                'environment' => $mode, 'name' => 'Laboratorium Rozliczeń', 'nip' => '9918002307',
                'line' => 'Przykładowa 10', 'postal' => '00-010', 'city' => 'Warszawa',
                'vat' => 'active', 'invoice' => 'both', 'ksef' => $ksef, 'bank' => str_repeat('0', 26),
                'contact' => 'billing@example.test', 'terms_version' => 'test-1', 'terms_url' => 'https://example.test/warunki',
            ])]);
        $tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
        foreach (['publication' => 1230, 'company-premium-30' => 4900, 'lead-answers-10' => 2450] as $sku => $gross) {
            $id = DB::table('finance_products')->where('sku', $sku)->value('id');
            DB::table('finance_products')->where('id', $id)->update(['state' => 'active']);
            DB::table('finance_prices')->insert(['product_id' => $id, 'tax_id' => $tax, 'gross' => $gross, 'starts_at' => now()->subDay()]);
        }
    }

    private function listing(User $user): Listing
    {
        $id = (int) DB::table('categories')->where('slug', 'elektrycy')->value('id');
        DB::table('category_listing_rules')->updateOrInsert(['category_id' => $id], ['policy' => '{"fee_grosze":800}', 'definitions' => '[]']);

        return Listing::forceCreate(['owner_id' => $user->id, 'public_id' => (string) Str::ulid(), 'category_id' => $id, 'title' => 'Płatna publikacja',
            'kind' => 'service', 'description' => '', 'status' => 'awaiting_payment', 'draft_data' => ['category_id' => $id, 'kind' => 'service'], 'progress' => 9]);
    }

    private function company(User $actor): stdClass
    {
        $id = DB::table('company_sites')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_id' => $actor->id, 'nip' => '9918002307',
            'name' => 'Próba księgowa', 'slug' => 'proba-ksiegowa', 'state' => 'published', 'registry' => '{}', 'draft_data' => '{}',
            'public_data' => '{}', 'search_text' => 'próba', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('company_sites')->where('id', $id)->firstOrFail();
    }

    /** @param list<array{sku:string,target:?string,quantity:int}> $lines */
    private function buy(User $buyer, array $lines, array $codes = [], bool $company = false, string $operator = 'test'): stdClass
    {
        $checkout = app(Checkout::class);
        $quote = $checkout->quote($buyer, $lines, $codes);
        $input = ['buyer' => ['kind' => $company ? 'company' : 'private', 'name' => 'Pierwotne dane nabywcy',
            'nip' => '9918002307', 'line' => 'Ulica 1', 'postal' => '00-001', 'city' => 'Warszawa'], 'operator' => $operator,
            'key' => (string) Str::uuid(), 'quote' => $quote['hash'], 'purchase_ip' => '127.0.0.1'];
        $order = $checkout->place($buyer, $lines, $codes, $input);
        $this->assertSame($order->id, $checkout->place($buyer, [], [], $input)->id);

        return $order;
    }

    private function tick(): void
    {
        app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 30);
    }

    private function signal(stdClass $order): stdClass
    {
        $payment = DB::table('finance_payments')->where('order_id', $order->id)->firstOrFail();
        $body = Finance::json(['reference' => $payment->reference, 'remote_id' => $payment->remote_id, 'gross' => $payment->gross, 'currency' => 'PLN']);
        $path = route('finance.webhook.test');
        $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TEST_SIGNATURE' => 'invalid'], $body)->assertBadRequest();
        for ($count = 0; $count < 10; $count++) {
            $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json',
                'HTTP_X_TEST_SIGNATURE' => hash_hmac('sha256', $body, self::KEY)], $body)->assertOk();
        }

        return $payment;
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_publication_checkout_capture_access_and_duplicate_callbacks(): void
    {
        $user = $this->account('Nabywca');
        $this->configure($user);
        $listing = $this->listing($user);
        $this->signedIn($user)->get(route('finance.shop'))->assertOk()->assertSee('Publikacja ogłoszenia');
        $this->post(route('finance.cart.add'), ['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1,
            'gross' => 1])->assertRedirect(route('finance.cart'));
        $this->get(route('finance.checkout'))->assertOk()->assertSee('12,30 zł')->assertSee('Zamawiam z obowiązkiem zapłaty');
        $order = $this->buy($user, [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]]);
        $this->assertSame(1230, $order->gross);
        $this->assertSame(1000, $order->net);
        $this->assertSame(230, $order->tax);
        $this->tick();
        $this->assertDatabaseCount('listing_publication_grants', 0);
        $this->get(route('finance.order', $order->public_id))->assertOk()->assertSee('Oczekuje na płatność');
        $payment = $this->signal($order);
        $this->assertDatabaseCount('finance_payment_events', 1);
        $this->assertDatabaseCount('listing_publication_grants', 0);
        $this->tick();
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'captured_payment_id' => $payment->id, 'status' => 'fulfilled']);
        $this->assertDatabaseCount('listing_publication_grants', 1);
        $this->assertSame('grant', app(PublicationRules::class)->evaluate($listing, $user)['result']);
        $this->assertDatabaseHas('finance_documents', ['order_id' => $order->id, 'kind' => 'invoice', 'gross' => 1230]);
        $invoice = DB::table('finance_documents')->where('kind', 'invoice')->firstOrFail();
        $this->assertStringContainsString('TEST-FV/', $invoice->number);
        $pdf = app(Documents::class)->pdf($invoice);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('DejaVuSans', $pdf);
        $this->assertStringContainsString('<P_13_1>10.00</P_13_1>', app(InvoiceXml::class)->generate($invoice));
        $this->assertStringNotContainsString('Pierwotne dane', $order->buyer_cipher);
        $this->signedIn($this->account('Inny użytkownik'))->get(route('finance.document', [$order->public_id, $invoice->public_id, 'pdf']))->assertNotFound();
    }

    public function test_price_versions_and_coupons_with_zero_order(): void
    {
        $actor = $this->account('Kupon');
        $this->configure($actor);
        $listing = $this->listing($actor);
        $lines = [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]];
        $quote = app(Checkout::class)->quote($actor, $lines, []);
        DB::table('finance_prices')->insert(['product_id' => $quote['items'][0]['product_id'], 'tax_id' => $quote['items'][0]['tax_id'],
            'gross' => 2460, 'starts_at' => now()->subMinute()]);
        $this->assertNotSame($quote['hash'], app(Checkout::class)->quote($actor, $lines, [])['hash']);
        DB::table('finance_coupons')->insert(['code' => 'DARMOWY', 'kind' => 'free', 'value' => 1, 'scope' => '{"skus":["publication"]}',
            'max_uses' => 1, 'per_user' => 1, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $order = $this->buy($actor, $lines, ['DARMOWY']);
        $this->assertSame(0, $order->gross);
        $this->assertSame(2460, $order->discount);
        $this->assertDatabaseCount('finance_payments', 0);
        $this->tick();
        $this->assertDatabaseCount('listing_publication_grants', 1);
        $this->expectException(ValidationException::class);
        app(Checkout::class)->quote($actor, [['sku' => 'publication', 'target' => $this->listing($actor)->public_id, 'quantity' => 1]], ['DARMOWY']);
    }

    public function test_partial_refund_is_reserved_approved_verified_and_corrected(): void
    {
        $buyer = $this->account('Zwroty');
        $admin = $this->account('Decyzja', 'administrator');
        $this->configure($buyer);
        $listing = $this->listing($buyer);
        $order = $this->buy($buyer, [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]]);
        $this->tick();
        $this->signal($order);
        $this->tick();
        $refunds = app(Refunds::class);
        $key = (string) Str::uuid();
        $request = $refunds->request($buyer, $order->id, 615, $key, 'Odstąpienie od części zakupu');
        $this->assertSame($request->id, $refunds->request($buyer, $order->id, 615, $key, 'Odstąpienie od części zakupu')->id);
        try {
            $refunds->request($buyer, $order->id, 616, (string) Str::uuid(), 'Druga rezerwacja');
            $this->fail('Przekroczono limit zwrotu.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'reserved_refund' => 615]);
        }
        $this->signedIn($this->account('Moderator', 'moderator'))->get(route('admin.finance.dashboard'))->assertForbidden();
        $this->signedIn($admin, false)->post(route('admin.finance.mutate', 'refund'), ['id' => $request->id, 'approve' => 1])->assertRedirect();
        $this->assertDatabaseHas('finance_refunds', ['id' => $request->id, 'state' => 'requested']);
        $this->signedIn($admin)->post(route('admin.finance.mutate', 'refund'), ['id' => $request->id, 'approve' => 1])->assertRedirect();
        $this->assertDatabaseHas('finance_refunds', ['id' => $request->id, 'state' => 'approved']);
        $this->tick();
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'refunded' => 615, 'reserved_refund' => 0, 'status' => 'partially_refunded']);
        $doc = DB::table('finance_documents')->where('kind', 'correction')->firstOrFail();
        $this->assertSame(-615, $doc->gross);
        $this->assertSame(-115, $doc->tax);
        $this->assertStringContainsString('<RodzajFaktury>KOR</RodzajFaktury>', app(InvoiceXml::class)->generate($doc));
    }

    public function test_company_package_and_paid_credits_recover_after_temporary_failure(): void
    {
        $buyer = $this->account('Firma', 'firma');
        $this->configure($buyer);
        $company = $this->company($buyer);
        $order = $this->buy($buyer, [
            ['sku' => 'company-premium-30', 'target' => $company->public_id, 'quantity' => 1],
            ['sku' => 'lead-answers-10', 'target' => $company->public_id, 'quantity' => 2],
        ], company: true);
        $this->tick();
        $payment = $this->signal($order);
        DB::table('company_sites')->where('id', $company->id)->update(['state' => 'suspended']);
        $this->tick();
        $this->assertDatabaseHas('finance_payments', ['id' => $payment->id, 'state' => 'captured']);
        $this->assertDatabaseCount('lead_grants', 0);
        DB::table('company_sites')->where('id', $company->id)->update(['state' => 'published']);
        DB::table('finance_work')->where('kind', 'fulfil')->update(['run_at' => now()->subMinute()]);
        $this->tick();
        $this->assertDatabaseHas('lead_grants', ['company_id' => $company->id, 'source' => 'purchase', 'total' => 20, 'available' => 20]);
        $this->assertDatabaseHas('company_grants', ['company_id' => $company->id, 'tier' => 'premium']);
        $this->assertDatabaseCount('finance_payments', 1);
        $this->signedIn($buyer)->get(route('finance.company', $company->public_id))->assertOk()->assertSee('Dostępne odpowiedzi');
        $this->signedIn($this->account('Obca firma'))->get(route('finance.company', $company->public_id))->assertNotFound();
    }

    public function test_late_capture_records_money_without_delivering_and_reports_payments(): void
    {
        $buyer = $this->account('Wygasłe');
        $this->configure($buyer);
        $listing = $this->listing($buyer);
        $order = $this->buy($buyer, [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]]);
        $this->tick();
        DB::table('finance_orders')->where('id', $order->id)->update(['expires_at' => now()->subMinute()]);
        app(PaymentFlow::class)->expire();
        $this->signal($order);
        $this->tick();
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'review']);
        $this->assertDatabaseHas('finance_issues', ['order_id' => $order->id, 'kind' => 'payment_late']);
        $this->assertDatabaseCount('listing_publication_grants', 0);
        $stats = app(Reports::class)->summary('AUTOMATED_TEST', now()->subDay()->toDateTimeString(), now()->addDay()->toDateTimeString());
        $this->assertSame(1230, (int) $stats['sales']->gross);
        $this->assertSame(0, (int) $stats['settlements']->entries);
    }

    public function test_lost_registration_response_is_not_posted_again_and_notice_recovers_payment(): void
    {
        $buyer = $this->account('Utracona odpowiedź');
        $this->configure($buyer, mode: 'SANDBOX');
        $this->app->instance('env', 'staging');
        config(['app.url' => 'https://localhost/ogloszenia', 'finance.mode' => 'SANDBOX',
            'finance.providers.p24.SANDBOX' => ['merchant' => '101', 'pos' => '102', 'crc' => 'crc-proby', 'key' => 'klucz-proby']]);
        $listing = $this->listing($buyer);
        $order = $this->buy($buyer, [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]], operator: 'p24');
        $payment = DB::table('finance_payments')->where('order_id', $order->id)->firstOrFail();
        $attempts = 0;
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.przelewy24.pl/api/v1/transaction/register' => static function () use (&$attempts) {
                $attempts++;
                throw new ConnectionException('Synthetic lost response');
            },
            'https://sandbox.przelewy24.pl/api/v1/transaction/by/sessionId/*' => Http::response(['data' => [
                'status' => 2, 'amount' => 1230, 'currency' => 'PLN', 'sessionId' => $payment->reference, 'orderId' => 445501,
            ]]),
        ]);
        $flow = app(PaymentFlow::class);
        $this->tick();
        $this->assertSame(1, $attempts);
        $this->assertDatabaseHas('finance_payments', ['id' => $payment->id, 'state' => 'unknown']);
        FinanceWork::queue('register', $payment->id, true);
        $this->tick();
        $this->assertSame(1, $attempts);

        $data = ['reference' => $payment->reference, 'remote_id' => '445501', 'merchant' => '101', 'gross' => 1230,
            'currency' => 'PLN', 'state' => 'reported'];
        $this->assertTrue($flow->accept('p24', 'payment', $data));
        $this->tick();
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'fulfilled']);
        $this->assertTrue($flow->accept('p24', 'payment', array_replace($data, ['state' => 'canceled'])));
        $this->assertDatabaseHas('finance_payments', ['id' => $payment->id, 'state' => 'captured']);
        $this->assertDatabaseCount('listing_publication_grants', 1);
    }

    public function test_expired_cron_lease_and_failed_smtp_keep_purchase_and_notifications_intact(): void
    {
        $buyer = $this->account('Przerwane zadanie');
        $this->configure($buyer);
        $listing = $this->listing($buyer);
        $order = $this->buy($buyer, [['sku' => 'publication', 'target' => $listing->public_id, 'quantity' => 1]]);
        DB::table('finance_work')->where('kind', 'register')->update(['status' => 'running', 'lease_until' => now()->subMinute(),
            'lease_key' => str_repeat('f', 32)]);
        $this->tick();
        $this->signal($order);
        $this->tick();
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'fulfilled']);
        app(NotificationMailWork::class)->tick(hrtime(true) + 2_000_000_000);
        $delivery = DB::table('notification_deliveries')->where('user_id', $buyer->id)->firstOrFail();
        Mail::shouldReceive('to')->once()->with($buyer->email)->andThrow(new TransportException('Connection could not be established with host SMTP test'));
        try {
            (new DeliverNotificationMail($delivery->id))->handle(app(NotificationPreferences::class));
            $this->fail('Oczekiwano awarii połączenia SMTP.');
        } catch (RuntimeException) {
            $this->assertDatabaseHas('notification_deliveries', ['id' => $delivery->id, 'state' => 'queued', 'attempts' => 1]);
        }
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'fulfilled']);
        $this->assertDatabaseCount('listing_publication_grants', 1);
    }

    public function test_statement_import_preserves_signed_net_and_detects_conflicting_reimports(): void
    {
        $actor = $this->account('Rozliczenia operatora', 'administrator');
        $file = tempnam(sys_get_temp_dir(), 'finanse-');
        $this->assertIsString($file);
        try {
            $header = implode(';', Reconciliation::COLUMNS);
            file_put_contents($file, $header."\nSETTLE-1;PAY-1;refund;1000;100;-1100;2026-12-04\n");
            $import = app(Reconciliation::class);
            $this->assertSame(1, $import->import($actor, 'p24', 'SANDBOX', '123', $file));
            $this->assertDatabaseHas('finance_settlements', ['entry_ref' => 'SETTLE-1', 'gross' => 1000, 'fee' => 100, 'net' => -1100]);
            $this->assertSame(0, $import->import($actor, 'p24', 'SANDBOX', '123', $file));
            file_put_contents($file, $header."\nSETTLE-1;PAY-1;refund;1000;150;-1150;2026-12-04\n");
            $this->assertSame(0, $import->import($actor, 'p24', 'SANDBOX', '123', $file));
            $this->assertDatabaseHas('finance_issues', ['kind' => 'statement_conflict']);
        } finally {
            unlink($file);
        }
    }

    public function test_production_and_disabled_modes_cannot_use_test_confirmation(): void
    {
        $actor = $this->account('Brak konfiguracji');
        $this->configure($actor);
        config(['finance.mode' => 'LIVE', 'finance.live_approved' => true, 'app.url' => 'https://localhost/ogloszenia']);
        $this->assertSame('DISABLED', Finance::mode());
        $this->signedIn($actor)->post(route('finance.test.confirm', (string) Str::ulid()))->assertNotFound();
        $this->expectException(ProviderFailure::class);
        app(Providers::class)->get('test', 'AUTOMATED_TEST');
    }

    private function offerSku(string $sku, int $gross): void
    {
        $product = DB::table('finance_products')->where('sku', $sku)->firstOrFail();
        $tax = DB::table('finance_tax_rates')->where('code', '23')->value('id');
        DB::table('finance_products')->where('id', $product->id)->update(['state' => 'active']);
        DB::table('finance_prices')->insert(['product_id' => $product->id, 'tax_id' => $tax,
            'gross' => $gross, 'starts_at' => now()->subDay()]);
    }

    private function visibleListing(User $user, string $title): Listing
    {
        return Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $user->id, 'category_id' => DB::table('categories')->where('slug', 'elektrycy')->value('id'),
            'location_id' => DB::table('locations')->where('slug', 'mokotow')->value('id'),
            'title' => $title, 'slug' => Str::slug($title), 'kind' => 'service', 'description' => 'Syntetyczny opis badanej oferty',
            'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subDay(), 'expires_at' => now()->addDays(30),
            'moderation_status' => 'approved',
        ]);
    }

    public function test_paid_package_is_delivered_once_and_eligible_units_are_consumed_once(): void
    {
        $actor = $this->account('Nabywca pakietu');
        $this->configure($actor);
        $this->offerSku('listings-category-5', 3999);
        $listing = $this->listing($actor);
        $order = $this->buy($actor, [['sku' => 'listings-category-5', 'target' => (string) $listing->category_id, 'quantity' => 1]]);
        $this->assertDatabaseCount('mon_credits', 0);
        $this->tick();
        $this->signal($order);
        $this->tick();
        $this->tick();
        $this->assertDatabaseCount('mon_credits', 1)->assertDatabaseHas('mon_credits', ['total' => 5, 'remaining' => 5, 'category_id' => $listing->category_id]);
        $this->assertSame(1, DB::table('finance_documents')->where(['order_id' => $order->id, 'kind' => 'invoice'])->count());
        $credit = DB::table('mon_credits')->firstOrFail();
        DB::table('mon_credits')->where('id', $credit->id)->update(['remaining' => 1]);
        DB::transaction(fn () => Credits::consume($credit, $actor->id, $listing->id, null));
        $this->assertDatabaseHas('mon_credits', ['remaining' => 0]);
        $this->assertDatabaseCount('mon_credit_uses', 1);
        $this->assertEquals('payment', app(PublicationRules::class)->evaluate($listing, $actor)['result']);
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => Credits::consume($credit, $actor->id, $listing->id, null));
    }

    public function test_manual_business_renewal_appends_one_paid_term_and_preserves_resources(): void
    {
        $actor = $this->account('Abonent testowy', 'firma');
        $this->configure($actor);
        $this->offerSku('plan-business-30d', 9900);
        $site = $this->company($actor);
        $lines = [['sku' => 'plan-business-30d', 'target' => $site->public_id, 'quantity' => 1]];
        $first = $this->buy($actor, $lines, company: true);
        $this->tick();
        $this->signal($first);
        $this->tick();
        $this->assertSame('business', CompanyPlans::active($site->id)['code']);
        $this->assertSame(5, CompanyPlans::limit($site->id, 'members'));
        $second = $this->buy($actor, $lines, company: true);
        $this->tick();
        $this->signal($second);
        $this->tick();
        $periods = DB::table('company_grants')->where('company_id', $site->id)->orderBy('id')->get();
        $this->assertCount(2, $periods);
        $this->assertSame($periods[0]->ends_at, $periods[1]->starts_at);
        $this->signedIn($actor)->post(route('monetization.cancel', $site->public_id))->assertRedirect();
        $this->get(route('monetization.company', $site->public_id))->assertOk()->assertSee('Automatyczne obciążenia są wyłączone');
        $this->assertFalse(Subscriptions::AUTOMATIC_RENEWAL);
        $this->travel(61)->days();
        $this->assertSame('free', CompanyPlans::active($site->id)['code']);
        $this->assertDatabaseCount('finance_orders', 2)->assertDatabaseHas('company_sites', ['id' => $site->id, 'state' => 'published']);
        $this->travelBack();
    }

    public function test_sponsored_selection_uses_filters_and_expires_before_cron(): void
    {
        $actor = $this->account('Promocja testowa');
        $this->configure($actor);
        $this->offerSku('listing-combo-1d', 499);
        $listing = $this->visibleListing($actor, 'Montaż i serwis oświetlenia');
        $order = $this->buy($actor, [['sku' => 'listing-combo-1d', 'target' => $listing->public_id, 'quantity' => 1]]);
        $this->tick();
        $this->signal($order);
        $this->tick();
        $query = Listing::publicCatalog()->where('status', 'published');
        $this->assertCount(1, PromotionInventory::select($query, 'listings', ['home']));
        $this->assertCount(0, PromotionInventory::select((clone $query)->where('price_grosze', '>', 50000), 'listings', ['home']));
        $this->get(route('home'))->assertOk()->assertSee('Promowane ogłoszenia');
        $this->travel(25)->hours();
        $this->assertCount(0, PromotionInventory::select($query, 'listings', ['home']));
        $this->get(route('home'))->assertOk()->assertDontSee('Promowane ogłoszenia');
        $this->assertDatabaseHas('mon_promotions', ['state' => 'running']);
        Promotions::tick(hrtime(true) + 1_000_000_000);
        $this->assertDatabaseHas('mon_promotions', ['state' => 'ended']);
        $this->assertEquals($listing->published_at->toDateTimeString(), $listing->fresh()->published_at->toDateTimeString());
        $this->travelBack();
    }

    public function test_financial_rollup_rebuild_uses_exact_warsaw_days_and_tracks_dirty_day(): void
    {
        $actor = $this->account('Raport testowy');
        $this->configure($actor);
        $this->offerSku('listings-personal-5', 3999);
        $order = $this->buy($actor, [['sku' => 'listings-personal-5', 'target' => '', 'quantity' => 1]]);
        $this->tick();
        $this->signal($order);
        $this->tick();
        $local = now('Europe/Warsaw')->toDateString();
        [$from, $until] = FinancialRollups::bounds($local);
        $report = app(Reports::class);
        $this->assertSame('source', $report->summary('AUTOMATED_TEST', $from, $until)['basis']);
        $rollup = app(FinancialRollups::class);
        $this->assertTrue($rollup->step('AUTOMATED_TEST'));
        $cached = $report->summary('AUTOMATED_TEST', $from, $until);
        $this->assertSame('daily', $cached['basis']);
        $this->assertSame(3999, $cached['sales']->gross);
        $this->assertTrue(FinancialRollups::verifyDay('AUTOMATED_TEST', $local));
        FinancialRollups::mark('AUTOMATED_TEST', $local);
        FinancialRollups::mark('AUTOMATED_TEST', $local);
        $this->assertSame('source', $report->summary('AUTOMATED_TEST', $from, $until)['basis']);
        FinancialRollups::rebuild('AUTOMATED_TEST');
        $this->assertTrue($rollup->step('AUTOMATED_TEST'));
        $this->assertSame(3999, $report->summary('AUTOMATED_TEST', $from, $until)['sales']->gross);
        $this->assertTrue(FinancialRollups::verifyDay('AUTOMATED_TEST', $local));
        $this->assertDatabaseCount('mon_finance_days', 1);
    }

    public function test_timed_manual_grant_requires_recent_admin_factor_and_expires(): void
    {
        $actor = $this->account('Administrator monetyzacji', 'administrator');
        $owner = $this->account('Odbiorca jednostek');
        $listing = $this->listing($owner);
        $payload = ['user' => $owner->public_id, 'units' => 1, 'days' => 1, 'reason' => 'Weryfikacja uprawnień wdrożeniowych'];
        $this->signedIn($actor, false)->post(route('admin.monetization.mutate', 'grant'), $payload)->assertRedirect();
        $this->assertDatabaseCount('mon_credits', 0);
        $this->signedIn($actor)->post(route('admin.monetization.mutate', 'grant'), $payload)->assertRedirect();
        $this->assertSame('grant', app(PublicationRules::class)->evaluate($listing, $owner)['result']);
        $this->travel(2)->days();
        $this->assertSame('payment', app(PublicationRules::class)->evaluate($listing, $owner)['result']);
        $this->assertDatabaseCount('mon_audit', 1);
        $this->travelBack();
    }
}
