<?php

namespace Tests\Feature;

use App\Modules\Administration\AdminAudit;
use App\Modules\Advertising\AdSense\Policy;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PaidListingControl;
use App\Modules\Monetization\Promotions;
use App\Modules\System\QueueHistory;
use App\Modules\System\RecordQueueProbe;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminFixTest extends TestCase
{
    use DatabaseTransactions;

    public function test_category_batch_validates_dictionaries_resumes_in_parts_and_preserves_a_paid_conflict(): void
    {
        $actor = $this->operator('moderator');
        $owner = $this->account('fix-transfer@example.test');
        $source = $this->category('fix-source', false, false);
        $target = $this->category('fix-target', true, true);
        $good = $this->listing($owner, $source);
        $invalid = $this->listing($owner, $source, ['parameters' => ['old_code' => 'unknown']]);
        $paid = $this->listing($owner, $source);
        $this->grant($paid);
        $stale = $this->listing($owner, $source);
        $rest = [];
        for ($i = 0; $i < 9; $i++) {
            $rest[] = $this->listing($owner, $source)->public_id;
        }
        $this->post(route('admin.listings.category.preview'), ['listing_ids' => [$good->public_id, $invalid->public_id, $paid->public_id, $stale->public_id, ...$rest],
            'reason' => 'Sprawdzono drzewo katalogu.', 'mapping' => 'new_code=old_code', 'destination' => $target,
        ])->assertRedirect();
        $batch = DB::table('listing_admin_batches')->where('actor_id', $actor->id)->firstOrFail();
        $url = route('admin.listings.category.show', $batch->public_id);
        $run = route('admin.listings.category.run', $batch->public_id);
        $this->get($url)->assertOk()->assertSee('Płatna publikacja wymaga')->assertSee('nie ma zgodnego odpowiednika');
        $this->assertSame($source, $good->refresh()->category_id);
        $stale->increment('edit_version');
        $this->post($run, ['confirm' => '1'])->assertRedirect($url);
        $this->assertGreaterThan(0, DB::table('listing_admin_batch_rows')->where('status', 'pending')->count());
        $this->post($run, ['confirm' => '1'])->assertRedirect($url);
        $this->assertDatabaseHas('listing_admin_batch_rows', ['listing_key' => $stale->public_id, 'status' => 'skipped']);
        $this->assertDatabaseHas('listing_admin_batch_rows', ['listing_key' => $paid->public_id, 'status' => 'skipped']);
        $this->assertSame($source, $paid->refresh()->category_id);
        $good->refresh();
        $this->assertSame($target, $good->category_id);
        $this->assertSame('awaiting_moderation', $good->status);
        $this->assertEquals(['old_code' => 'allowed', 'retained' => 'history', 'new_code' => 'allowed'], $good->parameters);
        $this->assertDatabaseHas('admin_audit_events', ['correlation' => $batch->public_id, 'operation' => 'listing.category.batch']);
        $this->assertDatabaseHas('listing_search_documents', ['listing_id' => $good->id]);
        $this->get(route('admin.listings.category.export', $batch->public_id))->assertOk()->assertDownload();
    }

    public function test_suspending_promoted_offer_preserves_payment_promotion_dates_and_eligibility_history(): void
    {
        $actor = $this->operator('administrator');
        $owner = $this->account('fix-paid@example.test');
        $listing = $this->listing($owner, $this->category('fix-visible', false, false));
        $grant = $this->grant($listing);
        $promo = Promotions::create('fixture-fix-visibility', $owner->id, $listing, null, 'highlight', 24, null);
        $starts = DB::table('mon_promotions')->where('id', $promo)->firstOrFail();
        $this->assertSame('running', $starts->state);
        $initial = Policy::revision('listing', $listing->public_id)['revision'];
        $this->get($listing->url())->assertOk();
        $this->visibility($listing, 'hide');
        $this->get($listing->url())->assertNotFound();
        $this->assertSame('approved', $listing->refresh()->moderation_status);
        $this->assertDatabaseMissing('mon_promotion_slots', ['promotion_id' => $promo]);
        $this->visibility($listing, 'resume');
        $after = DB::table('mon_promotions')->where('id', $promo)->firstOrFail();
        $this->assertSame($starts->starts_at, $after->starts_at);
        $this->assertSame($starts->ends_at, $after->ends_at);
        $this->assertDatabaseHas('mon_promotion_slots', ['promotion_id' => $promo]);
        $this->assertDatabaseHas('listing_publications', ['listing_id' => $listing->id, 'grant_id' => $grant]);
        $this->visibility($listing, 'review');
        $this->post(route('admin.listings.decision', $listing->public_id), ['decision' => 'approve', 'reason' => 'Potwierdzono poprawność treści.', 'confirm' => '1'])
            ->assertRedirect();
        $this->visibility($listing, 'resume');
        $this->assertNotSame($initial, Policy::revision('listing', $listing->public_id)['revision']);
        $newLocation = DB::table('locations')->where('slug', 'wola')->value('id');
        $this->visibility($listing, 'location', $newLocation);
        $this->assertSame('awaiting_moderation', $listing->refresh()->status);
        $this->assertSame($newLocation, $listing->location_id);
        $this->get($listing->url())->assertNotFound();
        $this->post(route('admin.listings.decision', $listing->public_id), ['decision' => 'approve', 'reason' => 'Sprawdzono nową lokalizację.', 'confirm' => '1'])
            ->assertRedirect();
        $this->visibility($listing, 'resume');
        $this->visibility($listing, 'archive');
        $this->get($listing->url())->assertNotFound();
        $this->assertDatabaseHas('mon_promotions', ['id' => $promo, 'starts_at' => $starts->starts_at, 'ends_at' => $starts->ends_at]);
        $this->visibility($listing, 'resume');
        $this->get($listing->url())->assertOk();
        $this->assertDatabaseHas('admin_audit_events', ['actor_id' => $actor->id, 'operation' => 'listing.control.resume']);
        $this->assertDatabaseCount('listing_publications', 1);
    }

    public function test_queue_logs_completion_cancellation_and_prunes_details_without_losing_aggregates(): void
    {
        $this->operator('administrator-techniczny');
        Queue::connection('database')->push((new RecordQueueProbe(921001))->beforeCommit(), '', 'portal-system');
        $current = DB::table('queue_history')->where('job_type', 'probe')->latest('id')->firstOrFail();
        $this->get(route('admin.queues.detail', $current->correlation))->assertOk()->assertSee('Anuluj próbę kontrolną');
        $this->post(route('admin.queues.cancel', $current->correlation), ['reason' => 'Anulowanie próbnego zadania.'])->assertRedirect();
        Queue::connection('database')->push((new RecordQueueProbe(921002))->beforeCommit(), '', 'portal-system');
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'portal-system', '--once' => true, '--tries' => 1])->assertSuccessful();
        $processed = DB::table('queue_history')->where('state', 'completed')->firstOrFail();
        $this->assertDatabaseHas('queue_history_events', ['history_id' => $processed->id, 'state' => 'running']);
        $this->get(route('admin.queues', ['state' => 'completed', 'type' => 'probe']))->assertOk()->assertSee($processed->correlation);
        DB::table('queue_history')->where('id', $processed->id)->update(['updated_at' => now()->subDays(32)]);
        app(QueueHistory::class)->prune();
        $this->assertDatabaseMissing('queue_history', ['id' => $processed->id]);
        $this->assertDatabaseHas('queue_history_days', ['job_type' => 'probe', 'state' => 'completed', 'events' => 1]);
    }

    public function test_unified_audit_applies_scope_filters_and_never_renders_finance_payload(): void
    {
        $actor = $this->operator('moderator');
        AdminAudit::record($actor, 'listing.category.batch', 'listing-batch', 'visible', ['success' => 1]);
        AdminAudit::record($actor, 'operation.update', 'finance-claim', 'restricted', ['secret_fixture' => 'PAYMENT-HIDDEN']);
        DB::table('finance_audit')->insert(['event' => 'finance-private-test', 'created_at' => now(), 'details' => '{"secret_fixture":"PAYMENT-HIDDEN"}']);
        $this->get(route('admin.audit', ['module' => 'bulk', 'operator' => $actor->id, 'record' => 'visible']))
            ->assertOk()->assertSee('listing.category.batch')->assertDontSee('PAYMENT-HIDDEN');
        $this->get(route('admin.audit', ['module' => 'payments']))->assertOk()->assertDontSee('finance-private-test')->assertDontSee('restricted');
        $this->get(route('admin.audit.export'))->assertForbidden();
        $this->operator('superadministrator', 'fix-admin-2@example.test');
        $this->get(route('admin.audit', ['module' => 'payments', 'operation' => 'finance-private-test']))
            ->assertOk()->assertSee('finance-private-test')->assertDontSee('PAYMENT-HIDDEN')->assertDontSee('restricted');
    }

    private function visibility(Listing $listing, string $action, ?int $location = null): void
    {
        $this->post(route('admin.listings.visibility', $listing->public_id), ['action' => $action,
            'reason' => 'Test decyzji o widoczności.', 'destination_location' => $location, 'confirm' => '1', 'version' => PaidListingControl::version($listing->refresh()),
        ])->assertRedirect(route('admin.listings.show', $listing->public_id));
    }

    private function account(string $address): User
    {
        return User::forceCreate(['name' => 'Konto testowe', 'email' => $address, 'password' => 'Test hasło 123!',
            'email_verified_at' => now(), 'two_factor_secret' => app(Totp::class)->secret()]);
    }

    private function operator(string $role, string $address = 'fix-admin@example.test'): User
    {
        $actor = $this->account($address);
        $actor->roles()->attach(DB::table('roles')->where('slug', $role)->value('id'));
        $this->withoutVite()->actingAs($actor)->withSession(['identity.version' => $actor->auth_version, 'identity.factor' => true, 'identity.confirmed' => now()->timestamp]);

        return $actor;
    }

    private function category(string $slug, bool $required, bool $destination): int
    {
        $id = DB::table('categories')->insertGetId(['name' => 'Kategoria '.$slug, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('category_listing_rules')->insert(['category_id' => $id,
            'policy' => '{"active_limit":40,"free_per_month":25}',
            'definitions' => json_encode([['id' => $destination ? 'new_code' : 'old_code', 'name' => 'Opcja testowa', 'required' => $required,
                'visible' => true, 'filterable' => true, 'type' => 'select', 'order' => 1, 'options' => ['allowed' => 'Zgodny słownik'],
                'rules' => []]], JSON_THROW_ON_ERROR)]);

        return $id;
    }

    /** @param array<string,mixed> $fields */
    private function listing(User $owner, int $category, array $fields = []): Listing
    {
        return Listing::forceCreate($fields + ['owner_id' => $owner->id, 'category_id' => $category, 'public_id' => (string) Str::ulid(),
            'status' => 'published', 'moderation_status' => 'approved', 'title' => 'Opublikowana oferta testowa', 'slug' => 'oferta-testowa',
            'description' => 'Długi opis używany przez test procesu moderacji i zmiany kategorii ogłoszenia.',
            'parameters' => ['old_code' => 'allowed', 'retained' => 'history'], 'price_mode' => 'quote',
            'kind' => 'other', 'location_id' => DB::table('locations')->where('slug', 'mokotow')->value('id'), 'published_at' => now()->subDay(), 'expires_at' => now()->addDays(3)]);
    }

    private function grant(Listing $listing): int
    {
        $id = DB::table('listing_publication_grants')->insertGetId(['listing_id' => $listing->id, 'user_id' => $listing->owner_id,
            'category_id' => $listing->category_id, 'kind' => $listing->kind, 'source_reference' => 'fixture:'.$listing->id,
            'expires_at' => $listing->expires_at, 'consumed_at' => $listing->published_at, 'amount_grosze' => 2500]);
        DB::table('listing_publications')->insert(['listing_id' => $listing->id, 'user_id' => $listing->owner_id,
            'policy_category_id' => $listing->category_id, 'kind' => $listing->kind, 'grant_id' => $id,
            'created_at' => $listing->published_at, 'expires_at' => $listing->expires_at]);

        return $id;
    }
}
