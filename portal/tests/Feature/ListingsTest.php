<?php

namespace Tests\Feature;

use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\CategoryRules;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Listings\ListingMaintenance;
use App\Modules\Listings\ListingPrice;
use App\Modules\Listings\ListingTransfer;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ListingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    private function account(string $name, string $role = 'prywatny'): User
    {
        $privileged = in_array($role, ['moderator', 'administrator'], true);
        $user = User::forceCreate([
            'email' => $name.'@example.test', 'name' => ucfirst($name), 'email_verified_at' => now(),
            'password' => 'izolowane-haslo-testowe-05', 'account_type' => $role === 'firma' ? 'company' : 'private',
            'two_factor_secret' => $privileged ? app(Totp::class)->secret() : null,
        ]);
        $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

        return $user;
    }

    private function access(User $user, bool $factor = false): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => $factor, 'identity.confirmed' => now()->timestamp]);
    }

    private function category(string $slug = 'uslugi'): int
    {
        return (int) DB::table('categories')->where('slug', $slug)->value('id');
    }

    private function location(): int
    {
        return (int) DB::table('locations')->where('slug', 'mokotow')->value('id');
    }

    private function draft(User $owner, bool $complete = false): Listing
    {
        $data = ['category_id' => $this->category(), 'kind' => 'service'];
        if ($complete) {
            $data += [
                'title' => 'Renowacja drewnianych mebli', 'description' => 'Renowacja drewnianych mebli na terenie Warszawy. Odbiór i terminy ustalamy indywidualnie.',
                'price_mode' => 'range', 'price_grosze' => 30000, 'price_to_grosze' => 65050, 'location_id' => $this->location(),
                'visibility' => 'public', 'parameters' => ['service_type' => 'Renowacja stolarska'], 'variant' => 'standard',
                'phone_cipher' => Crypt::encryptString('+48123123123'),
            ];
        }

        return Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $this->category(),
            'title' => '', 'description' => '', 'kind' => 'service', 'status' => 'draft', 'draft_data' => $data,
            'progress' => $complete ? 9 : 2, 'edit_version' => 1,
        ])->fresh();
    }

    private function submit(User $owner, Listing $listing): void
    {
        $this->access($owner)->post(route('listings.submit', $listing->public_id), ['version' => $listing->edit_version])->assertRedirect(route('listings.mine'));
        $listing->refresh();
    }

    private function approve(Listing $listing, User $moderator): void
    {
        $this->access($moderator, true)->post(route('admin.listings.decision', $listing->public_id), [
            'decision' => 'approve', 'reason' => 'Sprawdzono poprawność oferty.', 'confirm' => '1',
        ])->assertRedirect(route('admin.listings.show', $listing->public_id));
        $listing->refresh();
    }

    private function publish(User $owner, Listing $listing): void
    {
        $this->access($owner)->post(route('listings.action', $listing->public_id), ['action' => 'publish'])->assertRedirect(route('listings.mine'));
        $listing->refresh();
    }

    public function test_create_is_idempotent_and_wizard_resumes_with_owner_and_version_checks(): void
    {
        $user = $this->account('first');
        $data = ['key' => (string) Str::ulid(), 'category_id' => $this->category(), 'kind' => 'service'];
        $this->access($user)->post(route('listings.create'), $data + ['owner_id' => 123, 'status' => 'published'])->assertRedirect();
        $listing = Listing::query()->sole();
        $this->post(route('listings.create'), $data)->assertRedirect(route('listings.wizard', [$listing->public_id, 2]));
        $this->assertDatabaseCount('listings', 1);
        self::assertSame($user->id, $listing->owner_id);
        self::assertSame('draft', $listing->status);
        $this->get(route('listings.wizard', [$listing->public_id, 9]))->assertRedirect(route('listings.wizard', [$listing->public_id, 2]));
        $this->get(route('listings.mine'))->assertOk()->assertSee('Wznów szkic');
        $this->get(route('listing', $listing->public_id))->assertNotFound();
        $values = ['version' => 1, 'title' => 'Wymiana lampy w mieszkaniu',
            'description' => 'Oferuję wymianę opraw i montaż oświetlenia na terenie Warszawy.'];
        $this->patchJson(route('listings.save', [$listing->public_id, 2]), $values)->assertOk()->assertJsonPath('version', 2);
        $this->patchJson(route('listings.save', [$listing->public_id, 2]), $values)->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->access($this->account('outsider'))->get(route('listings.wizard', [$listing->public_id, 2]))->assertForbidden();
    }

    public function test_dynamic_attributes_inherit_and_price_ranges_are_validated_in_grosze(): void
    {
        $user = $this->account('parameters');
        $listing = $this->draft($user, true);
        $child = DB::table('categories')->insertGetId(['parent_id' => $this->category(), 'slug' => 'uslugi-dziecko-test', 'name' => 'Test dziedziczenia']);
        $listing->forceFill(['draft_data' => array_replace($listing->working(), ['category_id' => $child])])->save();
        $this->access($user)->patchJson(route('listings.save', [$listing->public_id, 3]), ['version' => 1, 'parameters' => ['injected' => '<a>']])
            ->assertUnprocessable()->assertJsonValidationErrors(['parameters', 'parameters.service_type']);
        $this->patchJson(route('listings.save', [$listing->public_id, 3]), [
            'version' => 1, 'parameters' => ['service_type' => 'Montaż', 'area' => ['city'], 'transport' => '0'],
        ])->assertOk();
        self::assertSame(false, $listing->refresh()->working()['parameters']['transport']);
        $this->patchJson(route('listings.save', [$listing->public_id, 5]), [
            'version' => 2, 'price_mode' => 'range', 'price' => '100,55', 'price_to' => '99,80',
        ])->assertUnprocessable()->assertJsonValidationErrors('price_to');
        $this->patchJson(route('listings.save', [$listing->public_id, 5]), [
            'version' => 2, 'price_mode' => 'range', 'price' => '1 234,56', 'price_to' => '2500',
        ])->assertOk();
        self::assertSame(123456, $listing->refresh()->working()['price_grosze']);
        self::assertSame(250000, $listing->working()['price_to_grosze']);
        self::assertSame('od 1 234,56 zł', ListingPrice::label('from', 123456, null));
    }

    public function test_private_media_are_validated_ordered_rotated_and_removed(): void
    {
        $owner = $this->account('photos');
        $item = $this->draft($owner, true);
        $this->access($owner);
        $endpoint = route('listings.image.upload', $item->public_id);
        $this->postJson($endpoint, ['image' => UploadedFile::fake()->createWithContent('niedozwolony.php.jpg', 'invalid')])->assertUnprocessable();
        $this->postJson($endpoint, ['image' => UploadedFile::fake()->createWithContent('uszkodzony.jpg', 'invalid')])->assertUnprocessable();
        $this->postJson($endpoint, ['image' => UploadedFile::fake()->image('1.jpg', 900, 600)])->assertCreated();
        $this->postJson($endpoint, ['image' => UploadedFile::fake()->image('2.png', 700, 500)])->assertCreated();
        [$a, $b] = $item->images()->pluck('id')->all();
        $this->get(route('listings.image.private', [$item->public_id, $a, 360]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('listing.image', [$item->public_id, $a, 360]))->assertNotFound();
        $this->put(route('listings.image.reorder', $item->public_id), ['order' => [$b, $a]])->assertRedirect();
        self::assertSame([$b, $a], $item->images()->pluck('id')->all());
        $this->post(route('listings.image.change', [$item->public_id, $b]), ['action' => 'cover'])->assertRedirect();
        $this->post(route('listings.image.change', [$item->public_id, $b]), ['action' => 'rotate'])->assertRedirect();
        $cover = $item->refresh()->coverImage;
        self::assertNotNull($cover);
        self::assertSame(500, $cover->width);
        self::assertSame(700, $cover->height);
        $this->post(route('listings.image.change', [$item->public_id, $a]), ['action' => 'remove'])->assertRedirect();
        $this->get(route('listings.image.private', [$item->public_id, $a, 360]))->assertNotFound();
        $this->access($this->account('other-photos'))->get(route('listings.image.private', [$item->public_id, $cover->id, 360]))->assertForbidden();
    }

    public function test_photo_limit_and_category_upload_quota_are_enforced(): void
    {
        $user = $this->account('quota');
        $item = $this->draft($user, true);
        $id = $this->category();
        DB::table('category_listing_rules')->where('category_id', $id)->update(['policy' => json_encode(['allowed' => ['service'], 'photos' => 1])]);
        app(CategoryRules::class)->invalidate();
        $this->access($user)->postJson(route('listings.image.upload', $item->public_id), ['image' => UploadedFile::fake()->image('a.jpg', 700, 520)])->assertCreated();
        $this->postJson(route('listings.image.upload', $item->public_id), ['image' => UploadedFile::fake()->image('b.jpg', 800, 560)])->assertUnprocessable();
        $this->assertDatabaseCount('listing_images', 1);
    }

    public function test_moderation_revisions_seo_and_ended_offers_do_not_expose_contacts(): void
    {
        $user = $this->account('publisher');
        $moderator = $this->account('moderator', 'moderator');
        $item = $this->draft($user, true);
        $this->submit($user, $item);
        $this->submit($user, $item);
        self::assertSame('awaiting_moderation', $item->status);
        $this->assertDatabaseCount('listing_revisions', 1);
        $this->get(route('listing', $item->public_id))->assertNotFound();
        $this->access($user)->post(route('admin.listings.decision', $item->public_id), ['decision' => 'approve'])->assertForbidden();
        $this->approve($item, $moderator);
        $this->publish($user, $item);
        self::assertSame('published', $item->status);
        config(['portal.seo.index' => true]);
        $this->get(route('listing', $item->public_id))->assertStatus(301)->assertRedirect($item->url());
        $this->get($item->url())->assertOk()->assertSee($item->title)->assertDontSee('+48123123123')->assertSee('application/ld+json');
        $this->get(route('sitemap'))->assertOk()->assertSee($item->url());
        $this->patchJson(route('listings.save', [$item->public_id, 2]), [
            'version' => $item->edit_version, 'title' => 'Druga wersja renowacji', 'description' => $item->description,
        ])->assertOk();
        $this->get($item->url())->assertNotFound();
        $this->submit($user, $item->refresh());
        $this->assertDatabaseCount('listing_revisions', 2);
        $this->approve($item, $moderator);
        $old = $item->url();
        $this->publish($user, $item);
        $this->get($old)->assertStatus(301)->assertRedirect($item->url());
        $this->access($user)->post(route('listings.action', $item->public_id), ['action' => 'complete'])->assertRedirect();
        $this->get($item->url())->assertGone()->assertDontSee('Druga wersja renowacji');
        $this->get(route('sitemap'))->assertOk()->assertDontSee($item->public_id);
    }

    public function test_paid_policy_never_accepts_client_supplied_payment_or_reuses_grant(): void
    {
        $owner = $this->account('payment');
        $mod = $this->account('mod-payment', 'moderator');
        $item = $this->draft($owner, true);
        DB::table('category_listing_rules')->where('category_id', $this->category())->update(['policy' => json_encode(['allowed' => ['service'], 'fee_grosze' => 1500])]);
        app(CategoryRules::class)->invalidate();
        $this->access($owner)->post(route('listings.submit', $item->public_id), ['version' => 1, 'paid' => 1, 'status' => 'published', 'grant_id' => 123])->assertRedirect();
        self::assertSame('awaiting_payment', $item->refresh()->status);
        $this->post(route('listings.action', $item->public_id), ['action' => 'publish'])->assertSessionHasErrors('action');
        DB::table('listing_publication_grants')->insert([
            'listing_id' => $item->id, 'user_id' => $owner->id, 'category_id' => $this->category(), 'kind' => 'service', 'source_reference' => 'izolowane-testowe-uprawnienie',
            'amount_grosze' => 1500, 'expires_at' => now()->addDay(),
        ]);
        $this->submit($owner, $item);
        $this->approve($item, $mod);
        $this->publish($owner, $item);
        self::assertSame('published', $item->status);
        $this->assertDatabaseCount('listing_publications', 1);
        $this->post(route('listings.action', $item->public_id), ['action' => 'pause'])->assertRedirect();
        $this->post(route('listings.action', $item->public_id), ['action' => 'renew'])->assertRedirect();
        self::assertSame('awaiting_payment', $item->refresh()->status);
        $this->assertDatabaseCount('listing_publications', 1);
    }

    public function test_rejection_renewal_expiry_and_cron_idempotence(): void
    {
        $owner = $this->account('renew');
        $moderator = $this->account('mod-renew', 'moderator');
        $item = $this->draft($owner, true);
        $this->submit($owner, $item);
        $this->access($moderator, true)->post(route('admin.listings.decision', $item->public_id), [
            'decision' => 'reject', 'confirm' => '1', 'reason' => 'Wymagany przejrzysty opis.',
        ])->assertRedirect();
        $this->get(route('listing', $item->public_id))->assertNotFound();
        $this->submit($owner, $item->refresh());
        $this->approve($item, $moderator);
        $this->publish($owner, $item);
        $item->forceFill(['expires_at' => now()->subMinute()])->save();
        app(ListingMaintenance::class)->tick();
        app(ListingMaintenance::class)->tick();
        self::assertSame('expired', $item->refresh()->status);
        self::assertSame(1, DB::table('listing_events')->where('listing_id', $item->id)->where('action', 'expire')->count());
        $this->access($owner)->post(route('listings.action', $item->public_id), ['action' => 'renew'])->assertRedirect();
        self::assertSame('awaiting_moderation', $item->refresh()->status);
    }

    public function test_favorites_contact_analytics_and_reports_are_scoped(): void
    {
        $seller = $this->account('seller');
        $buyer = $this->account('buyer');
        $mod = $this->account('moderator-analytics', 'moderator');
        $item = $this->draft($seller, true);
        $this->submit($seller, $item);
        $this->approve($item, $mod);
        $this->publish($seller, $item);
        $this->access($buyer)->withHeader('User-Agent', 'Mozilla/5.0 Chromium');
        $this->get($item->url())->assertOk()->assertDontSee('+48123123123');
        $this->get($item->url())->assertOk();
        $this->post(route('listing.engagement', [$item->public_id, 'calls']))->assertForbidden();
        $this->post(route('listing.contact', $item->public_id))->assertOk()->assertSee('+48123123123')->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('listing.engagement', [$item->public_id, 'calls']))->assertNoContent();
        $this->post(route('favorites.add', $item->public_id))->assertRedirect();
        $this->post(route('favorites.add', $item->public_id))->assertRedirect();
        $this->assertDatabaseCount('listing_favorites', 1);
        $this->assertDatabaseHas('listing_daily_stats', ['listing_id' => $item->id, 'views' => 1, 'visitors' => 1, 'calls' => 1, 'reveals' => 1, 'favorites' => 1]);
        $this->get(route('favorites'))->assertOk()->assertSee($item->title);
        $this->get(route('listings.statistics', $item->public_id))->assertForbidden();
        $this->post(route('reports.store', $item->public_id), ['reason' => 'fraud', 'description' => 'Proszę zweryfikować wiarygodność danych.', 'belief' => '1'])->assertRedirect();
        $report = DB::table('listing_reports')->first();
        $this->access($mod, true)->post(route('admin.listings.reports.resolve', $report->public_id), [
            'status' => 'dismissed', 'decision' => 'Nie potwierdzono nieprawidłowości w danych.', 'note' => 'Notatka kontrolna', 'confirm' => '1',
        ])->assertRedirect();
        $this->access($buyer)->get(route('reports.show', $report->public_id))->assertOk()->assertSee('Oddalone')->assertDontSee('Notatka kontrolna');
        $this->post(route('reports.appeal', $report->public_id), ['appeal' => 'Proszę sprawdzić dodatkowe informacje o ofercie.'])->assertRedirect();
        $this->assertDatabaseHas('listing_reports', ['status' => 'appealed']);
    }

    public function test_transfer_creates_drafts_once_and_never_exposes_unrelated_rows(): void
    {
        $owner = $this->account('import');
        $another = $this->account('another');
        $this->draft($another, true);
        $header = 'kind,category,title,description,price_mode,price,location,parameters';
        $row = 'service,uslugi,Stolarskie prace na Mokotowie,Opis obejmuje prace stolarskie i terminy uzgadniane z klientem.,fixed,"250,50",mokotow,"{""service_type"":""Stolarstwo""}"';
        $this->access($owner)->post(route('listings.import.preview'), ['file' => UploadedFile::fake()->createWithContent('dane.csv', "$header\n$row\n$row\n")])
            ->assertOk()->assertSee('Znaleziono duplikat');
        $batch = DB::table('listing_imports')->value('public_id');
        $this->access($another)->post(route('listings.import', $batch))->assertNotFound();
        $this->access($owner)->post(route('listings.import', $batch))->assertRedirect();
        $this->post(route('listings.import', $batch))->assertRedirect();
        $parsed = Listing::query()->where('owner_id', $owner->id)->sole();
        self::assertSame('draft', $parsed->status);
        self::assertSame(25050, $parsed->working()['price_grosze']);
        $csv = $this->get(route('listings.export', ['format' => 'csv']))->assertDownload()->streamedContent();
        self::assertStringContainsString('Stolarskie prace', $csv);
        self::assertStringNotContainsString('Renowacja drewnianych mebli', $csv);
        $json = $this->get(route('listings.export', ['format' => 'json']))->assertDownload()->streamedContent();
        $entries = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertCount(1, $entries);
        self::assertSame(['service_type' => 'Stolarstwo'], $entries[0]['parameters']);
        self::assertSame('mokotow', $entries[0]['location']);
        self::assertSame("'=SUM(A1)", ListingTransfer::csvCell('=SUM(A1)'));
    }

    public function test_atomic_bulk_denies_foreign_ids_and_enforces_allowed_transitions(): void
    {
        $owner = $this->account('bulk');
        $first = $this->draft($owner);
        $other = $this->draft($this->account('outside-bulk'));
        $data = ['action' => 'archive', 'confirm' => '1'];
        $this->access($owner)->post(route('listings.bulk'), $data + ['listing_ids' => [$first->public_id, $other->public_id]])->assertForbidden();
        self::assertSame('draft', $first->refresh()->status);
        $this->post(route('listings.bulk'), $data + ['listing_ids' => [$first->public_id]])->assertRedirect();
        self::assertSame('archived', $first->refresh()->status);
        self::assertContains('renew', ListingLifecycle::actions($first));
    }
}
