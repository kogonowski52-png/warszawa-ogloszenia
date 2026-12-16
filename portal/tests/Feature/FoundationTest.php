<?php

namespace Tests\Feature;

use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\System\RecordQueueProbe;
use App\Modules\System\RunPortalCron;
use App\Modules\Users\User;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FoundationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $prefix = 'test'): User
    {
        return User::query()->forceCreate([
            'name' => 'Konto testowe',
            'email' => $prefix.'-'.Str::random(10).'@example.test',
            'password' => Str::random(32),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function listing(User $owner, array $overrides = []): Listing
    {
        return Listing::query()->forceCreate(array_replace([
            'public_id' => (string) Str::ulid(),
            'owner_id' => $owner->id,
            'category_id' => DB::table('categories')->where('slug', 'motoryzacja')->value('id'),
            'location_id' => DB::table('locations')->where('slug', 'wola')->value('id'),
            'title' => 'Rower testowy na Woli',
            'description' => 'Oferta testowa zestawu integracyjnego.',
            'status' => 'published',
            'price_grosze' => 14550,
            'published_at' => now()->subMinute(),
        ], $overrides));
    }

    public function test_it_connects_to_mysql_and_seeds_only_reference_data(): void
    {
        $this->seed();
        $this->seed();

        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame('+00:00', DB::selectOne('SELECT @@session.time_zone AS tz')->tz);
        self::assertSame('InnoDB', DB::selectOne("SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listings'")->engine);
        self::assertSame('utf8mb4_0900_ai_ci', DB::selectOne('SELECT @@collation_connection AS collation')->collation);
        $this->assertDatabaseCount('roles', 21)->assertDatabaseCount('permission_role', 224)
            ->assertDatabaseCount('users', 0)->assertDatabaseCount('listings', 0)
            ->assertDatabaseCount('finance_orders', 0)->assertDatabaseCount('finance_documents', 0);
        self::assertSame(110, DB::table('permission_role as pr')->join('permissions as p', 'p.id', '=', 'pr.permission_id')
            ->where('p.slug', 'not like', 'finance.%')->where('p.slug', 'not like', 'monetization.%')->where('p.slug', 'not like', 'advertising.%')
            ->where('p.slug', 'not like', 'adsense.%')->where('p.slug', 'not like', 'cms.%')->count());
        self::assertSame(['adsense.configure', 'adsense.moderate', 'adsense.reports'], DB::table('permission_role as pr')
            ->join('roles as r', 'r.id', '=', 'pr.role_id')->join('permissions as p', 'p.id', '=', 'pr.permission_id')
            ->where('r.slug', 'administrator')->where('p.slug', 'like', 'adsense.%')->orderBy('p.slug')->pluck('p.slug')->all());
        self::assertSame(18, DB::table('locations')->where('kind', 'district')->count());

        $this->get(route('home'))->assertOk()->assertSee('Czekamy na pierwsze ogłoszenia')
            ->assertDontSee('Prototyp')->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->get(route('categories'))->assertOk()->assertSee('Motoryzacja');
        $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertDontSee('<loc>', false);
    }

    public function test_published_projection_excludes_drafts_expired_and_future_rows(): void
    {
        $this->seed();
        $owner = $this->user();
        $published = $this->listing($owner);
        $draft = $this->listing($owner, ['title' => 'Oferta robocza', 'status' => 'draft']);
        $expired = $this->listing($owner, ['title' => 'Oferta wygasła', 'expires_at' => now()->subSecond()]);
        $future = $this->listing($owner, ['title' => 'Oferta w przyszłości', 'published_at' => now()->addMinute()]);
        $this->get(route('home'))->assertOk()->assertSee($published->title)->assertSee('145,50 zł')
            ->assertDontSee($draft->title)->assertDontSee($expired->title)->assertDontSee($future->title);

        foreach ([$draft, $future] as $private) {
            $this->get(route('listing', $private->public_id))->assertNotFound();
        }

        $this->get(route('listing', $expired->public_id))->assertGone()->assertDontSee($expired->title);
        $this->get(route('listing', $published->public_id))->assertOk()->assertSee($published->description);
    }

    public function test_detail_escapes_text_and_filters_cover_names(): void
    {
        $this->seed();
        $offer = $this->listing($this->user(), [
            'title' => '<script>alert(1)</script>',
            'cover_filename' => '../../.env',
        ]);

        self::assertNull($offer->coverUrl());
        $this->get(route('listing', $offer->public_id))->assertOk()
            ->assertSee($offer->title)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_search_filters_price_and_redirects_invalid_filters_to_named_route(): void
    {
        $this->seed();
        $owner = $this->user();
        $this->listing($owner, ['title' => 'Tania oferta', 'price_grosze' => 2500]);
        $this->listing($owner, ['title' => 'Droga oferta', 'price_grosze' => 25000]);
        $this->get(route('search', ['lokalizacja' => 'wola', 'cena_do' => 50]))->assertOk()
            ->assertSee('Tania oferta')->assertDontSee('Droga oferta');
        $this->get(route('search', ['cena_od' => 60, 'cena_do' => 20]))->assertRedirect(route('search'))->assertSessionHasErrors('cena_do');
        $this->get(route('search', ['sortuj' => 'users.password']))->assertRedirect(route('search'))->assertSessionHasErrors('sortuj');
    }

    public function test_catalog_rejects_an_invalid_foreign_key(): void
    {
        $this->seed();
        $owner = $this->user();
        $this->expectException(QueryException::class);
        $this->listing($owner, ['category_id' => 99999]);
    }

    public function test_admin_is_separate_and_requires_permission(): void
    {
        $this->seed();
        $member = $this->user()->forceFill(['email_verified_at' => now()]);
        $member->save();
        $this->get(route('admin.home'))->assertRedirect(route('login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs($member)->withSession(['identity.version' => $member->auth_version])->get(route('admin.home'))->assertForbidden();
        $this->get(route('account'))->assertOk()->assertSee($member->email);
        $member->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        $member->unsetRelation('roles');
        $this->get(route('admin.home'))->assertRedirect(route('security.index'));
        $member->forceFill(['two_factor_secret' => app(Totp::class)->secret()])->save();
        $this->withSession(['identity.factor' => true])->get(route('admin.home'))->assertOk()->assertSee('Dziennik audytu')
            ->assertDontSee('site-header')->assertDontSee('site-footer')->assertHeader('Cache-Control', 'no-store, private');

        foreach (['queues', 'audit', 'settings'] as $page) {
            $this->get(route('admin.'.$page))->assertOk();
        }
    }

    public function test_owner_policy_denies_other_users(): void
    {
        $this->seed();
        $owner = $this->user();
        $offer = $this->listing($owner);

        self::assertTrue(Gate::forUser($owner)->allows('manage', $offer));
        self::assertFalse(Gate::forUser($this->user())->allows('manage', $offer));
    }

    public function test_probe_is_idempotent_and_lock_prevents_concurrent_batch(): void
    {
        $job = new RecordQueueProbe(123);
        $job->handle();
        $job->handle();
        $this->assertDatabaseCount('audit_events', 1);
        $store = Cache::store('database')->getStore();
        self::assertInstanceOf(LockProvider::class, $store);
        $lock = $store->lock(RunPortalCron::LEASE, 60);
        self::assertTrue($lock->get());
        try {
            $this->artisan('portal:cron', ['--probe' => true])->expectsOutput('Przetwarzanie trwa w innym procesie.')->assertSuccessful();
            $this->assertDatabaseCount('jobs', 0);
        } finally {
            $lock->release();
        }
    }
}
