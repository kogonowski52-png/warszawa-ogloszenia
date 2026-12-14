<?php

namespace Tests\Feature;

use App\Modules\Advertising\AdSense\Policy;
use App\Modules\Advertising\AdSense\Reports;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdSenseTest extends TestCase
{
    use RefreshDatabase;

    private const AGENT = 'Mozilla/5.0 Chrome/140.0';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
        config(['adsense.test_enabled' => true]);
        $this->withCredentials()->withHeader('User-Agent', self::AGENT);
    }

    public function test_default_off_and_authorized_admin_with_inactive_live_gate(): void
    {
        $this->assertDatabaseCount('adsense_placements', 29)->assertDatabaseCount('adsense_daily', 0);
        $this->assertSame(4, DB::table('adsense_placements as a')->join('ad_placements as p', 'p.id', '=', 'a.placement_id')
            ->where('p.surface', 'cms')->where('a.enabled', false)->count());
        $this->get(route('home'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertDontSee('data-adsense-ticket', false)->assertDontSee('googlesyndication.com', false);
        $this->get(route('admin.adsense.index'))->assertRedirect();
        $user = $this->user();
        $this->actingAs($user)->withSession(['identity.version' => $user->auth_version]);
        $this->get(route('admin.adsense.index'))->assertForbidden();
        $admin = $this->user(true);
        $this->actingAs($admin)->withSession(['identity.version' => $admin->auth_version, 'identity.factor' => true,
            'identity.confirmed' => time(), 'identity.admin_last' => time()]);
        $this->get(route('admin.adsense.index'))->assertOk()->assertSee('Emisja i diagnostyka')->assertSee('Rozmiar danych reklamowych');
        $this->from(route('admin.adsense.index'))->post(route('admin.adsense.update', 'settings'), [
            'mode' => 'live', 'publisher' => 'pub-1234567890123456', 'fallback_order' => 'house_first',
            'cmp_id' => 28, 'cmp_path' => '/test.js', 'retention_days' => 90, 'reason' => 'Kontrola bramki',
        ])->assertSessionHasErrors('mode');
        $this->assertDatabaseHas('adsense_settings', ['id' => 1, 'mode' => 'off']);
        DB::table('adsense_settings')->where('id', 1)->update(['publisher' => 'pub-1234567890123456']);
        $this->get(route('admin.adsense.ads-txt'))->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
    }

    public function test_consent_withdrawal_empty_slot_and_runtime_policy_are_checked_again(): void
    {
        DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'test']);
        DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => true]);
        $id = DB::table('ad_placements')->where('code', 'home')->value('id');
        DB::table('adsense_placements')->where('placement_id', $id)->update(['enabled' => true, 'unit' => '100']);
        $home = $this->get(route('home'))->assertOk()->assertSee('data-adsense-consent="no"', false);
        $session = config('session.cookie');
        $this->withUnencryptedCookie($session, $home->getCookie($session, decrypt: false)->getValue());
        preg_match('/data-adsense-ticket="([^"]+)"/', $home->getContent(), $ticket);
        $data = ['ticket' => $ticket[1]];
        $this->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'off']);
        $cookie = 'warszawa_uslugi_privacy';
        $this->post(route('privacy.save'), ['choice' => 'save', 'ads' => 1])->assertRedirect(route('privacy.center'))->assertCookie($cookie);
        $this->withCookies([$cookie => Finance::json(['version' => 1, 'ads' => true, 'measurement' => false])]);
        $this->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'test']);
        DB::table('adsense_placements')->where('placement_id', $id)->update(['unit' => null]);
        $this->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'empty']);
        DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => false]);
        $this->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'off']);
        DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => true]);
        $this->withHeader('Sec-GPC', '1')->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'off']);
        $this->withHeader('Sec-GPC', '0');
        $this->post(route('privacy.save'), ['choice' => 'reject'])->assertCookie($cookie);
        $this->withCookies([$cookie => Finance::json(['version' => 1, 'ads' => false])])
            ->postJson(route('adsense.permit'), $data)->assertExactJson(['mode' => 'off']);
        $this->get(route('login'))->assertOk()->assertDontSee('data-adsense-ticket', false);
        Http::assertNothingSent();
    }

    public function test_hierarchy_and_review_are_specific_to_the_current_public_revision(): void
    {
        $owner = $this->user();
        $category = DB::table('categories')->where('slug', 'elektrycy')->firstOrFail();
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $category->id,
            'location_id' => DB::table('locations')->where('slug', 'wola')->value('id'),
            'title' => 'Sprawdzona usługa', 'description' => 'Treść oceniona przez moderatora.',
            'status' => 'published', 'moderation_status' => 'approved', 'published_at' => now()->subMinute(),
        ]);
        DB::table('adsense_routes')->where('route', 'listing')->update(['enabled' => true]);
        DB::table('adsense_categories')->insert(['category_id' => $category->id, 'allowed' => true]);
        self::assertFalse(Policy::allowed('listing', $listing->public_id, []));
        $revision = Policy::revision('listing', $listing->public_id);
        Policy::review('listing', $listing->public_id, $revision['revision'], true);
        self::assertTrue(Policy::allowed('listing', $listing->public_id, []));
        DB::table('adsense_categories')->insert(['category_id' => $category->parent_id, 'allowed' => false]);
        self::assertFalse(Policy::allowed('listing', $listing->public_id, []));
        DB::table('adsense_categories')->where('category_id', $category->parent_id)->delete();
        $listing->forceFill(['description' => 'Po zmianie treści wymagana jest nowa ocena.'])->save();
        self::assertFalse(Policy::allowed('listing', $listing->public_id, []));
        $listing->forceFill(['visibility' => 'unlisted'])->save();
        self::assertNull(Policy::revision('listing', $listing->public_id));
        self::assertFalse(Policy::allowed('finance.checkout', null, []));
    }

    public function test_report_api_and_csv_store_provider_metrics_without_financial_entries(): void
    {
        config(['adsense.oauth.client_id' => 'test-id', 'adsense.oauth.client_secret' => 'fixture-only',
            'adsense.oauth.refresh_token' => 'fixture-only']);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fixture-only']),
            'adsense.googleapis.com/v2/accounts/*' => Http::response([
                'headers' => [['name' => 'DATE'], ['name' => 'IMPRESSIONS'], ['name' => 'CLICKS'], ['name' => 'ESTIMATED_EARNINGS', 'currencyCode' => 'PLN']],
                'rows' => [['cells' => array_map(fn (string $value): array => compact('value'), ['2026-12-01', '120', '7', '1.234567'])]],
            ]),
        ]);
        $range = ['from' => '2026-12-01', 'until' => '2026-12-04'];
        $publisher = 'pub-1234567890123456';
        $reports = app(Reports::class);
        self::assertSame(1, $reports->fromApi($publisher, 'PLN', $range));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'metrics=IMPRESSIONS&metrics=CLICKS&metrics=ESTIMATED_EARNINGS')
            && $request->hasHeader('Authorization', 'Bearer fixture-only'));
        $this->assertDatabaseHas('adsense_daily', ['day' => '2026-12-01', 'impressions' => 120, 'earnings_micros' => 1234567, 'source' => 'api']);
        $csv = UploadedFile::fake()->createWithContent('test.csv', "DATE,IMPRESSIONS,CLICKS,ESTIMATED_EARNINGS\n2026-12-01,122,8,1.25\n2026-12-02,0,0,-0.000002\n");
        $reports->fromCsv($publisher, 'PLN', $csv, $range);
        self::assertSame(2, $reports->fromCsv($publisher, 'PLN', $csv, $range));
        $this->assertDatabaseCount('adsense_daily', 2)->assertDatabaseCount('finance_orders', 0)->assertDatabaseCount('ad_events', 0);
        $this->assertDatabaseHas('adsense_daily', ['day' => '2026-12-01', 'earnings_micros' => 1250000, 'source' => 'csv']);
        $this->assertDatabaseHas('adsense_daily', ['day' => '2026-12-02', 'earnings_micros' => -2, 'source' => 'csv']);
    }

    private function user(bool $admin = false): User
    {
        $user = User::forceCreate(['name' => 'Użytkownik testowy', 'email' => Str::ulid().'@example.test',
            'password' => Str::random(), 'email_verified_at' => now(), 'two_factor_secret' => $admin ? app(Totp::class)->secret() : null]);
        $user->roles()->attach(Role::query()->where('slug', $admin ? 'administrator' : 'prywatny')->firstOrFail());

        return $user;
    }
}
