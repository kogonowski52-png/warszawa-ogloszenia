<?php

namespace Tests\Feature;

use App\Modules\Advertising\AdBookings;
use App\Modules\Advertising\AdCampaigns;
use App\Modules\Advertising\AdDelivery;
use App\Modules\Advertising\AdEvents;
use App\Modules\Advertising\AdMedia;
use App\Modules\Advertising\AdReports;
use App\Modules\Advertising\Ads;
use App\Modules\Advertising\AdSense\Policy as AdSensePolicy;
use App\Modules\Finance\Checkout;
use App\Modules\Finance\Delivery;
use App\Modules\Finance\Finance;
use App\Modules\Finance\FinanceWork;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Tests\TestCase;

final class AdvertisingTest extends TestCase
{
    use RefreshDatabase;

    private const AGENT = 'Mozilla/5.0 Chrome/140.0';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['portal.features.advertising' => true, 'portal.features.ad_sales' => true,
            'finance.mode' => 'AUTOMATED_TEST', 'finance.test_key' => str_repeat('t', 40)]);
        DB::table('ad_settings')->where('id', 1)->update(['enabled' => true, 'sales_enabled' => true]);
    }

    private function account(string $role = 'prywatny'): User
    {
        $privileged = $role === 'administrator';
        $user = User::forceCreate(['name' => 'Reklamodawca', 'email' => Str::ulid().'@example.test', 'password' => 'test-kampanii-reklamowej',
            'email_verified_at' => now(), 'two_factor_secret' => $privileged ? app(Totp::class)->secret() : null]);
        $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

        return $user;
    }

    private function sign(User $user, bool $recent = true): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => (bool) $user->two_factor_secret,
            'identity.confirmed' => $recent ? now()->timestamp : 0, 'identity.admin_last' => now()->timestamp]);
    }

    private function campaign(User $user, array $fields = [], string $placement = 'home', bool $withCreative = true): stdClass
    {
        $advertiser = AdCampaigns::enroll($user, ['public_name' => 'Warszawski reklamodawca', 'payer_name' => 'Partner lokalny']);
        $id = AdCampaigns::create($user, $advertiser, 'Konkretny cel kampanii', ($fields['model'] ?? 'house') === 'house');
        DB::table('ad_campaigns')->where('public_id', $id)->update($fields + ['state' => 'approved', 'approved_identity' => '{"name":"Warszawski reklamodawca","payer":"Partner lokalny"}']);
        $campaign = DB::table('ad_campaigns')->where('public_id', $id)->firstOrFail();
        $slot = DB::table('ad_placements')->where('code', $placement)->value('id');
        DB::table('ad_campaign_slots')->insert(['campaign_id' => $campaign->id, 'placement_id' => $slot]);
        if ($withCreative) {
            $material = AdMedia::upload($campaign, $user, ['title' => 'Zamów pomiar', 'format' => 'native', 'device' => 'all',
                'cta' => 'Zapytaj', 'destination' => 'https://example.com/pomiar'], null);
            DB::table('ad_creatives')->where('public_id', $material)->update(['state' => 'approved']);
        }

        return $campaign;
    }

    private function browser(string $agent = self::AGENT): Request
    {
        $request = Request::create('https://localhost/ogloszenia/', server: ['HTTP_USER_AGENT' => $agent]);
        $session = app('session')->driver();
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }

    private function configureFinance(User $user): void
    {
        DB::table('finance_sellers')->insert(['effective_at' => now()->subDay(), 'created_by' => $user->id, 'approved_by' => $user->id,
            'approved_at' => now(), 'profile_cipher' => Finance::seal(['environment' => Finance::mode(), 'name' => 'Operator testowy',
                'nip' => '9918002307', 'line' => 'Testowa 1', 'postal' => '00-010', 'city' => 'Warszawa',
                'vat' => 'active', 'invoice' => 'both', 'ksef' => 'none', 'bank' => str_repeat('0', 26),
                'terms_version' => 'test', 'terms_url' => 'https://example.com/warunki', 'contact' => 'finanse@example.test'])]);
        $tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
        $product = DB::table('finance_products')->insertGetId(['public_id' => (string) Str::ulid(), 'sku' => 'ad-1-day',
            'name' => 'Reklama przez 1 dzień', 'description' => 'Kontrolowana oferta', 'kind' => 'ad_campaign', 'state' => 'active',
            'period_days' => 1, 'delivery' => '{"model":"time","sale_mode":"exclusive"}']);
        DB::table('finance_prices')->insert(['product_id' => $product, 'tax_id' => $tax, 'gross' => 4900, 'starts_at' => now()->subDay()]);
    }

    public function test_inventory_offer_defaults_and_private_paths(): void
    {
        $this->assertDatabaseCount('ad_formats', 8)->assertDatabaseCount('ad_placements', 29)->assertDatabaseCount('ad_events', 0);
        $this->assertDatabaseHas('ad_placements', ['code' => 'cms-article-inline', 'enabled' => 0, 'bookable' => 0]);
        $this->get(route('ads.offer'))->assertOk()->assertSee('Reklama w Warszawa Usługi')->assertDontSee('adsbygoogle');
        $this->get(route('home'))->assertOk()->assertDontSee('data-placement=', false);
        $this->get(route('ads.index'))->assertRedirect();
        config(['finance.mode' => 'LIVE']);
        self::assertFalse(Ads::sales());
    }

    public function test_exclusive_hold_overlap_expiry_and_late_capture_cannot_take_slot(): void
    {
        $one = $this->account();
        $two = $this->account();
        $this->configureFinance($one);
        $fields = ['model' => 'time', 'sale_mode' => 'exclusive'];
        $first = $this->campaign($one, $fields);
        $second = $this->campaign($two, $fields);
        $hold = AdBookings::hold($first->id, $one->id);
        $cart = [['sku' => 'ad-1-day', 'quantity' => 1, 'target' => $first->public_id]];
        $checkout = app(Checkout::class);
        $quote = $checkout->quote($one, $cart, []);
        self::assertSame($hold->id, Finance::decode($quote['items'][0]['delivery'])['booking_id']);
        $order = $checkout->place($one, $cart, [], ['buyer' => ['kind' => 'private', 'name' => 'Kupujący',
            'line' => 'Ulica 1', 'postal' => '00-001', 'city' => 'Warszawa'], 'operator' => 'test',
            'key' => (string) Str::uuid(), 'quote' => $quote['hash'], 'purchase_ip' => '127.0.0.1']);
        self::assertSame($hold->hold_until, substr($order->expires_at, 0, 19));
        try {
            AdBookings::hold($second->id, $two->id);
            self::fail('Druga kampania uzyskała wyłączność.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey('ad', $error->errors());
        }
        $this->travel(16)->minutes();
        $other = AdBookings::hold($second->id, $two->id);
        self::assertNotSame($hold->id, $other->id);
        self::assertTrue(DB::transaction(fn (): bool => AdBookings::capture($order->id, false)));
        $this->assertDatabaseHas('ad_bookings', ['id' => $hold->id, 'state' => 'review']);
        $this->assertDatabaseHas('finance_issues', ['order_id' => $order->id, 'kind' => 'ad_booking_late']);
        $this->assertDatabaseHas('ad_bookings', ['id' => $other->id, 'state' => 'held']);
    }

    public function test_campaign_ownership_and_admin_with_recent_two_factor(): void
    {
        $owner = $this->account();
        $stranger = $this->account();
        $admin = $this->account('administrator');
        $campaign = $this->campaign($owner);
        $this->sign($stranger)->get(route('ads.details', $campaign->public_id))->assertNotFound();
        $this->get(route('ads.report', $campaign->public_id))->assertNotFound();
        $material = DB::table('ad_creatives')->where('advertiser_id', $campaign->advertiser_id)->firstOrFail();
        $this->get(route('ads.media', $material->public_id))->assertNotFound();
        $this->sign($owner)->get(route('ads.wizard', [$campaign->public_id, 8]))->assertOk()->assertSee('Podgląd materiałów');
        $this->sign($admin, false)->post(route('admin.ads.mutate', 'settings'),
            ['enabled' => 0, 'hold_minutes' => 15, 'reason' => 'Test zabezpieczenia'])->assertRedirect();
        self::assertTrue((bool) Ads::settings()->enabled);
        $this->sign($admin)->post(route('admin.ads.mutate', 'settings'),
            ['enabled' => 0, 'hold_minutes' => 15, 'reason' => 'Test zatrzymania emisji'])->assertRedirect();
        self::assertFalse((bool) Ads::settings()->enabled);
        $this->assertDatabaseHas('ad_audit', ['action' => 'admin.settings', 'actor_id' => $admin->id]);
    }

    public function test_targeting_devices_consents_and_expiry_apply_to_latest_approved_material(): void
    {
        $owner = $this->account();
        $category = (int) DB::table('categories')->where('slug', 'ogrodzenia')->value('id');
        self::assertGreaterThan(0, $category);
        $location = (int) DB::table('locations')->where('slug', 'mokotow')->value('id');
        $campaign = $this->campaign($owner, ['devices' => '["desktop"]',
            'targeting' => Finance::json(['categories' => [$category], 'locations' => [$location]])], 'listing-search-native');
        $delivery = app(AdDelivery::class);
        $browser = $this->browser();
        $codes = ['listing-search-native'];
        $context = ['category' => $category, 'location' => $location];
        $initial = $delivery->batch($browser, $codes, $context)['listing-search-native'];
        self::assertSame('https://example.com/pomiar', $initial['creative']->destination);
        self::assertSame([], $delivery->batch($browser, $codes, ['category' => $category]));
        self::assertSame([], $delivery->batch($this->browser('Mozilla/5.0 iPhone Mobile'), $codes, $context));
        $new = AdMedia::upload($campaign, $owner, ['format' => 'native', 'title' => 'Kolejna wersja', 'device' => 'all', 'cta' => 'Otwórz',
            'destination' => 'https://example.org/nowy-cel', 'previous' => $initial['creative']->public_id], null);
        self::assertSame($initial['creative']->id, $delivery->batch($browser, $codes, $context)['listing-search-native']['creative']->id);
        DB::table('ad_creatives')->where('public_id', $new)->update(['state' => 'approved']);
        self::assertSame($new, $delivery->batch($browser, $codes, $context)['listing-search-native']['creative']->public_id);
        $browser->headers->set('Sec-GPC', '1');
        self::assertNull($delivery->batch($browser, $codes, $context)['listing-search-native']['token']);
        DB::table('categories')->where('id', $category)->update(['ad_policy' => 'restricted']);
        self::assertSame([], $delivery->batch($browser, $codes, $context));
        DB::table('categories')->where('id', $category)->update(['ad_policy' => 'allowed']);
        $this->travel(2)->days();
        self::assertSame([], app(AdDelivery::class)->batch($browser, ['listing-search-native'], $context));
    }

    public function test_qualified_events_budget_deduplication_correction_and_resumable_rollup(): void
    {
        $owner = $this->account();
        $row = $this->campaign($owner, ['units' => 1], 'home-local');
        $request = $this->browser();
        $delivery = app(AdDelivery::class);
        $first = AdDelivery::readTicket($delivery->batch($request, ['home-local'])['home-local']['token']);
        $second = AdDelivery::readTicket($delivery->batch($request, ['home-local'])['home-local']['token']);
        self::assertNotNull($first);
        self::assertNotNull($second);
        $events = app(AdEvents::class);
        self::assertFalse($events->record($request, $first, 'visible'));
        self::assertTrue($events->record($request, $first, 'loaded'));
        self::assertTrue($events->record($request, $second, 'loaded'));
        $this->travel(2)->seconds();
        self::assertTrue($events->record($request, $first, 'visible'));
        self::assertFalse($events->record($request, $first, 'visible'));
        self::assertFalse($events->record($request, $second, 'visible'));
        self::assertTrue($events->record($request, $first, 'click'));
        self::assertFalse($events->record($request, $first, 'click'));
        $request->headers->set('Sec-Purpose', 'prefetch');
        self::assertFalse($events->record($request, $second, 'click'));
        $request->headers->remove('Sec-Purpose');
        $request->headers->set('DNT', '1');
        self::assertFalse($events->record($request, $second, 'click'));
        $this->assertDatabaseHas('ad_campaigns', ['id' => $row->id, 'used_units' => 1]);
        $eventId = (int) DB::table('ad_events')->where('kind', 'visible')->value('id');
        AdEvents::correct($eventId, $owner->id, 'Weryfikacja odrzuciła ruch');
        AdEvents::correct($eventId, $owner->id, 'Powtórne wywołanie');
        $this->assertDatabaseHas('ad_campaigns', ['id' => $row->id, 'used_units' => 0]);
        while (AdReports::step(2)) {
        }
        AdReports::startRebuild();
        self::assertTrue(AdReports::step(2));
        $this->assertDatabaseHas('ad_rollup_state', ['id' => 1, 'generation' => 1, 'rebuild_generation' => 2]);
        while (AdReports::step(2)) {
        }
        $this->assertDatabaseHas('ad_rollup_state', ['id' => 1, 'generation' => 2, 'rebuild_generation' => null]);
        $this->assertDatabaseHas('ad_daily', ['generation' => 2, 'campaign_id' => $row->id, 'loaded' => 2, 'visible' => 1, 'units' => 0, 'clicks' => 1, 'rejected_clicks' => 1, 'invalid' => 4]);
    }

    public function test_wizard_upload_guards_and_finance_work_reuses_document_ledger(): void
    {
        $owner = $this->account();
        $this->configureFinance($owner);
        $row = $this->campaign($owner, ['model' => 'time', 'sale_mode' => 'exclusive', 'state' => 'draft'], 'home-local');
        $this->sign($owner)->postJson(route('ads.save', [$row->public_id, 1]), ['revision' => 1, 'name' => 'Zmieniony szkic', 'goal' => 'Rozpoznawalność'])
            ->assertOk()->assertJson(['revision' => 2]);
        $this->postJson(route('ads.save', [$row->public_id, 1]), ['revision' => 1, 'name' => 'Stare okno'])->assertUnprocessable();
        $this->post(route('ads.upload', $row->public_id), ['format' => 'native', 'title' => 'Prywatny adres', 'device' => 'all', 'cta' => 'Sprawdź',
            'destination' => 'https://127.0.0.1/', 'image' => UploadedFile::fake()->createWithContent('plik.png', 'nie-obraz')])->assertSessionHasErrors('destination');
        $this->post(route('ads.upload', $row->public_id), ['format' => 'native', 'title' => 'Uszkodzony plik', 'device' => 'all', 'cta' => 'Sprawdź',
            'destination' => 'https://example.com/', 'image' => UploadedFile::fake()->createWithContent('plik.png', 'nie-obraz')])->assertSessionHasErrors('image');
        $this->post(route('ads.act', $row->public_id), ['operation' => 'submit'])->assertRedirect(route('ads.wizard', [$row->public_id, 10]));
        $this->post(route('finance.cart.add'), ['sku' => 'ad-1-day', 'target' => $row->public_id, 'quantity' => 1])->assertRedirect(route('finance.cart'));
        $this->get(route('finance.checkout'))->assertOk()->assertSee('Reklama przez 1 dzień');
        $cart = [['sku' => 'ad-1-day', 'target' => $row->public_id, 'quantity' => 1]];
        $checkout = app(Checkout::class);
        $quote = $checkout->quote($owner, $cart, []);
        self::assertSame(4900, $quote['gross']);
        $order = $checkout->place($owner, $cart, [], ['buyer' => ['kind' => 'private', 'name' => 'Kupujący',
            'line' => 'Ulica 1', 'postal' => '00-001', 'city' => 'Warszawa'], 'operator' => 'test',
            'key' => (string) Str::uuid(), 'quote' => $quote['hash'], 'purchase_ip' => '127.0.0.1']);
        app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 20);
        $this->post(route('finance.test.confirm', $order->public_id))->assertRedirect();
        app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 20);
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'fulfilled']);
        $this->assertDatabaseHas('ad_bookings', ['order_id' => $order->id, 'state' => 'confirmed']);
        $this->assertDatabaseHas('finance_documents', ['order_id' => $order->id, 'kind' => 'invoice']);
        self::assertSame([], app(AdDelivery::class)->batch($this->browser(), ['home-local']));
        DB::table('ad_campaigns')->where('id', $row->id)->update(['state' => 'approved']);
        self::assertArrayHasKey('home-local', app(AdDelivery::class)->batch($this->browser(), ['home-local']));
        DB::transaction(fn () => AdBookings::releaseOrder($order->id, 'refunded'));
        self::assertSame([], app(AdDelivery::class)->batch($this->browser(), ['home-local']));
    }

    public function test_combined_campaign_pro_and_promotions_fulfil_once_with_the_paid_reservation(): void
    {
        $owner = $this->account('firma');
        $this->configureFinance($owner);
        $sitePublic = (string) Str::ulid();
        $site = DB::table('company_sites')->insertGetId([
            'public_id' => $sitePublic, 'owner_id' => $owner->id, 'nip' => '9918002307',
            'registry' => '{}', 'slug' => 'spolka-testowa', 'name' => 'Spółka testowa', 'state' => 'published',
            'draft_data' => '{}', 'public_data' => '{}', 'search_text' => 'spółka', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('finance_products')->where('sku', 'ad-1-day')->update(['delivery' => Finance::json([
            'model' => 'time', 'sale_mode' => 'exclusive', 'listing_promo_units' => 2, 'company_promo_units' => 1, 'pro_days' => 30,
        ])]);
        $advertiser = AdCampaigns::enroll($owner, ['company' => $sitePublic, 'public_name' => 'Spółka testowa', 'payer_name' => 'Spółka testowa']);
        $id = AdCampaigns::create($owner, $advertiser, 'Pakiet łączony z PRO');
        $campaign = DB::table('ad_campaigns')->where('public_id', $id)->firstOrFail();
        DB::table('ad_campaigns')->where('id', $campaign->id)->update(['state' => 'submitted', 'sale_mode' => 'exclusive']);
        $placement = DB::table('ad_placements')->where('code', 'home')->value('id');
        DB::table('ad_campaign_slots')->insert(['campaign_id' => $campaign->id, 'placement_id' => $placement]);
        $hold = AdBookings::hold($campaign->id, $owner->id);
        $cart = [['sku' => 'ad-1-day', 'quantity' => 1, 'target' => $id]];
        $checkout = app(Checkout::class);
        $quote = $checkout->quote($owner, $cart, []);
        $order = $checkout->place($owner, $cart, [], ['buyer' => ['kind' => 'company', 'name' => 'Spółka testowa', 'nip' => '9918002307',
            'line' => 'Ulica 1', 'postal' => '00-001', 'city' => 'Warszawa'], 'operator' => 'test',
            'key' => (string) Str::uuid(), 'quote' => $quote['hash'], 'purchase_ip' => '127.0.0.1']);
        self::assertFalse(AdSensePolicy::paidReservation($placement));
        $this->assertDatabaseCount('company_grants', 0)->assertDatabaseCount('mon_credits', 0);
        app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 20);
        $this->sign($owner)->post(route('finance.test.confirm', $order->public_id))->assertRedirect();
        app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 20);
        $this->assertDatabaseHas('finance_orders', ['id' => $order->id, 'status' => 'fulfilled']);
        $this->assertDatabaseHas('ad_bookings', ['id' => $hold->id, 'order_id' => $order->id, 'state' => 'confirmed']);
        self::assertTrue(AdSensePolicy::paidReservation($placement));
        app(Delivery::class)->fulfil($order->id);
        $item = DB::table('finance_items')->where('order_id', $order->id)->firstOrFail();
        $this->assertDatabaseCount('mon_credits', 2)->assertDatabaseCount('company_grants', 1);
        $this->assertDatabaseHas('mon_credits', ['company_id' => $site, 'finance_item_id' => $item->id, 'kind' => 'listing_promo', 'remaining' => 2]);
        $this->assertDatabaseHas('mon_credits', ['company_id' => $site, 'finance_item_id' => $item->id, 'kind' => 'company_promo', 'remaining' => 1]);
        $this->assertDatabaseHas('company_grants', ['company_id' => $site, 'finance_item_id' => $item->id, 'tier' => 'pro', 'origin' => 'bundle']);
    }

    public function test_retention_rebuild_preserves_report_totals_and_keeps_paid_record(): void
    {
        $owner = $this->account();
        $house = $this->campaign($owner);
        $paid = $this->campaign($owner, ['model' => 'time'], withCreative: false);
        $day = now('Europe/Warsaw')->subDays(100)->toDateString();
        $dimensions = [
            'creative_id' => DB::table('ad_creatives')->where('advertiser_id', $house->advertiser_id)->value('id'),
            'placement_id' => DB::table('ad_placements')->where('code', 'home')->value('id'),
            'device' => 'desktop', 'day' => $day, 'kind' => 'visible', 'units' => 1, 'created_at' => now()->subDays(100),
        ];
        DB::table('ad_events')->insert([
            ['token_id' => (string) Str::ulid(), 'campaign_id' => $house->id, 'cost_milli_grosze' => 0] + $dimensions,
            ['token_id' => (string) Str::ulid(), 'campaign_id' => $paid->id, 'cost_milli_grosze' => 10] + $dimensions,
        ]);
        self::assertTrue(AdReports::step());
        $range = ['from' => $day, 'until' => $day];
        $state = fn (): stdClass => DB::table('ad_rollup_state')->where('id', 1)->firstOrFail();
        $expected = AdReports::totals(AdReports::query($state(), $range, null));
        self::assertSame(2, $expected['units']);
        self::assertSame(1, AdReports::archive(90));
        $this->assertDatabaseCount('ad_daily_archive', 1)->assertDatabaseCount('ad_events', 1)
            ->assertDatabaseHas('ad_events', ['campaign_id' => $paid->id, 'cost_milli_grosze' => 10]);
        self::assertSame($expected, AdReports::totals(AdReports::query($state(), $range, null)));
        AdReports::startRebuild();
        self::assertSame(0, AdReports::archive(90));
        for ($step = 0; $step < 5 && AdReports::step(1); $step++) {
        }
        self::assertNull($state()->rebuild_generation);
        self::assertSame($expected, AdReports::totals(AdReports::query($state(), $range, null)));
    }

    public function test_campaign_notices_use_independent_user_preferences(): void
    {
        $owner = $this->account();
        $row = $this->campaign($owner);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'type' => 'ad.campaign',
            'reference' => $row->public_id, 'mail_due_at' => null]);
        DB::table('notification_preferences')->insert(['user_id' => $owner->id, 'topic' => 'advertising', 'in_app' => false, 'email' => 'off']);
        $second = AdCampaigns::create($owner, $row->advertiser_id, 'Szkic przy wstrzymanych powiadomieniach');
        $this->assertDatabaseMissing('notifications', ['user_id' => $owner->id, 'type' => 'ad.campaign', 'reference' => $second]);
    }

    public function test_sponsored_brief_is_reviewed_with_its_product_still_inactive(): void
    {
        $admin = $this->account('administrator');
        $row = $this->campaign($this->account());
        $this->sign($admin)->post(route('admin.ads.mutate', 'sponsored'), [
            'advertiser' => $row->advertiser_id, 'subject' => 'Budowa ogrodzenia', 'instructions' => 'Przygotuj rozmowę z wykonawcą.',
            'reason' => 'Pierwszy brief do przygotowania',
        ])->assertRedirect();
        $brief = DB::table('ad_sponsored_briefs')->firstOrFail();
        $this->post(route('admin.ads.mutate', 'sponsored'), [
            'id' => $brief->public_id, 'state' => 'commissioned', 'editor' => $admin->public_id, 'reason' => 'Przydzielono redaktora',
        ])->assertRedirect();
        $this->post(route('admin.ads.mutate', 'sponsored'), [
            'id' => $brief->public_id, 'state' => 'review', 'reason' => 'Brief gotowy do oceny',
        ])->assertRedirect();
        $this->post(route('admin.ads.mutate', 'sponsored'), [
            'id' => $brief->public_id, 'state' => 'approved', 'reason' => 'Zatwierdzono brief',
            'planned_at' => now('Europe/Warsaw')->addDays(3)->format('Y-m-d\\TH:i'),
        ])->assertRedirect();
        $this->assertDatabaseHas('ad_sponsored_briefs', ['id' => $brief->id, 'state' => 'approved', 'order_id' => null]);
        $this->assertDatabaseHas('finance_products', ['id' => $brief->product_id, 'state' => 'draft']);
    }

    public function test_native_logo_is_a_private_versioned_raster_until_approval(): void
    {
        $owner = $this->account();
        $row = $this->campaign($owner, [], 'home-local', false);
        $id = AdMedia::upload($row, $owner, ['title' => 'Próba logo', 'format' => 'native', 'device' => 'all',
            'cta' => 'Sprawdź', 'destination' => 'https://example.com/logo'], null, UploadedFile::fake()->image('logo.png', 160, 160));
        $this->sign($owner)->get(route('ads.media', [$id, 'variant' => 'logo']))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->sign($this->account())->get(route('ads.media', [$id, 'variant' => 'logo']))->assertNotFound();
        self::assertSame([], app(AdDelivery::class)->batch($this->browser(), ['home-local']));
        DB::table('ad_creatives')->where('public_id', $id)->update(['state' => 'approved']);
        $delivery = app(AdDelivery::class)->batch($this->browser('Mozilla/5.0 Chrome/141.0'), ['home-local'])['home-local'];
        $this->get($delivery['logo'])->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_warsaw_day_on_dst_and_destination_rules(): void
    {
        self::assertSame(['2026-03-28 11:00:00', '2026-03-29 10:00:00'], Ads::interval('2026-03-28T12:00', 1));
        foreach (['http://example.com', 'https://localhost', 'https://router.internal/', 'https://192.168.0.1',
            'https://example.com:81', 'https://example.com@evil.com/', 'https://example.com/%0d%0aLocation:test', 'javascript:alert(1)'] as $url) {
            self::assertFalse(AdMedia::safeUrl($url), $url);
        }
        self::assertTrue(AdMedia::safeUrl('https://example.com:443/oferta?q=1'));
    }
}
