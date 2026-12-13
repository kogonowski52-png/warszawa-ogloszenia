<?php

namespace Tests\Feature;

use App\Modules\Administration\DashboardTotals;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\System\RecordQueueProbe;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminWorkspaceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_renders_live_metrics_for_authorized_operator(): void
    {
        $this->withoutVite()->asAdmin('superadministrator');
        $this->get(route('admin.home', ['period' => 'month']))
            ->assertOk()
            ->assertSee('Widoczne ogłoszenia')
            ->assertSee('Aktywne konta')
            ->assertSee('Wyszukaj w administracji')
            ->assertSee('Faktury i dokumenty');
    }

    public function test_dashboard_uses_the_completed_catalog_totals_until_the_next_sweep(): void
    {
        $owner = $this->account('Właściciel oferty', 'licznik-pulpitu@example.test');
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'title' => 'Ogłoszenie widoczne',
            'description' => 'Przykładowa treść oferty.', 'category_id' => DB::table('categories')->where('slug', 'uslugi')->value('id'),
            'location_id' => DB::table('locations')->where('slug', 'mokotow')->value('id'), 'status' => 'published',
            'published_at' => now()->subMinute(), 'expires_at' => now()->addDay(),
        ]);
        $totals = app(DashboardTotals::class);
        $this->assertTrue($totals->advance('listings'));
        $this->assertSame(1, $totals->read('listings')['count']);
        $this->assertSame(1, $totals->read('listings')['expiring']);
        $listing->forceFill(['status' => 'paused'])->save();
        $this->assertFalse($totals->advance('listings'));
        $this->assertSame(1, $totals->read('listings')['count']);
        DB::table('admin_dashboard_totals')->where('surface', 'listings')->update(['measured_at' => now()->subMinutes(16)]);
        $this->assertTrue($totals->advance('listings'));
        $this->assertSame(0, $totals->read('listings')['count']);
    }

    public function test_lookup_checks_email_permission_and_has_no_query_parameter(): void
    {
        $subject = $this->account('Szukane konto', 'szukane@example.test');
        $operator = $this->asAdmin('test-obsluga');
        $operator->roles()->firstOrFail()->permissions()->attach(DB::table('permissions')
            ->whereIn('slug', ['portal-admin', 'users.read'])->pluck('id'));

        $this->post(route('admin.lookup.submit'), ['q' => $subject->email])
            ->assertOk()->assertDontSee($subject->name)->assertSee('Brak wyników');
        $this->post(route('admin.lookup.submit'), ['q' => $subject->public_id])
            ->assertOk()->assertSee($subject->name)->assertSee(route('admin.users.show', $subject->public_id))
            ->assertDontSee('Faktury i dokumenty');
    }

    public function test_appearance_draft_can_be_previewed_published_and_restored(): void
    {
        $this->asAdmin('superadministrator');
        $this->get(route('admin.appearance'))->assertOk()->assertSee('Historia konfiguracji');
        $this->get(route('admin.homepage'))->assertOk()->assertSee('Budownictwo');
        $this->get(route('admin.media.index'))->assertOk()->assertSee('Biblioteka mediów');
        $this->post(route('admin.menu.save'), [
            'area' => 'main', 'version' => 0, 'intent' => 'save',
            'rows' => [['label' => 'Sprawdź aktualne oferty', 'target' => 'search', 'visible' => 'all', 'order' => 1]],
        ])->assertRedirect(route('admin.menu', ['area' => 'main']));
        $draft = DB::table('portal_installation')->value('appearance_draft');
        $this->get(route('home'))->assertOk()->assertDontSee('Sprawdź aktualne oferty');
        $this->get(route('admin.appearance.preview', $draft))->assertOk()->assertSee('Sprawdź aktualne oferty')
            ->assertSee('noindex')->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('admin.appearance.restore', $draft), ['version' => 0])->assertSessionHasErrors('version');
        $this->post(route('admin.appearance.restore', $draft), ['version' => $draft])->assertRedirect(route('admin.appearance'));
        $published = DB::table('portal_installation')->value('appearance_version');
        $this->get(route('home'))->assertOk()->assertSee('Sprawdź aktualne oferty');
        $this->post(route('admin.appearance.defaults'), ['version' => $published])->assertRedirect(route('admin.appearance'));
        $this->get(route('home'))->assertOk()->assertDontSee('Sprawdź aktualne oferty');
        $this->assertDatabaseHas('admin_audit_events', ['operation' => 'appearance.restore']);
    }

    public function test_homepage_configured_sections_render_only_selected_real_sources(): void
    {
        $this->asAdmin('redaktor');
        $sections = [
            'search' => ['enabled' => '1', 'order' => '1'],
            'properties' => ['enabled' => '1', 'order' => '2', 'heading' => 'Oferty mieszkaniowe', 'layout' => 'list', 'limit' => '3'],
        ];
        $this->post(route('admin.homepage.save'), ['version' => 0, 'intent' => 'save', 'sections' => $sections])->assertRedirect(route('admin.homepage'));
        $draft = DB::table('portal_installation')->value('appearance_draft');
        $this->get(route('admin.appearance.preview', $draft))->assertOk()->assertSee('Oferty mieszkaniowe')->assertDontSee('premium-hero-photo');
        $this->get(route('admin.queues'))->assertForbidden();
        $this->withSession(['identity.factor' => false])->get(route('admin.appearance.preview', $draft))->assertRedirect(route('login'));
    }

    public function test_system_status_maintenance_and_backups_remain_gated(): void
    {
        $this->asAdmin('superadministrator');
        $this->get(route('admin.diagnostics'))->assertOk()->assertSee('PHP HTTP')->assertSee('Nieznany')->assertDontSee('APP_KEY');
        $this->get(route('admin.queues'))->assertOk()->assertSee('Ostatni poprawny CRON');
        $this->post(route('admin.backups.store'), [
            'scope' => 'full', 'date' => now('Europe/Warsaw')->subDay()->format('Y-m-d\TH:i'), 'bytes' => 377,
            'sha256' => str_repeat('d', 64), 'checked' => 1,
        ])->assertRedirect(route('admin.backups'));
        $this->get(route('admin.backups'))->assertOk()->assertSee(str_repeat('d', 64));
        $this->post(route('admin.maintenance.save'), ['enabled' => 1, 'message' => 'Aktualizacja środowiska próby.'])
            ->assertRedirect(route('admin.maintenance'));
        $this->get(route('home'))->assertStatus(503)->assertSee('Aktualizacja środowiska próby.')->assertHeader('Retry-After', '300');
        $this->get(route('admin.home'))->assertOk();
        $this->post(route('admin.maintenance.save'), ['enabled' => 0])->assertRedirect(route('admin.maintenance'));
        $this->get(route('home'))->assertOk();
        $this->get(route('admin.audit', ['operation' => 'backup.register']))->assertOk()->assertSee('backup.register');
        $this->assertDatabaseHas('admin_audit_events', ['operation' => 'installation.maintenance']);
    }

    public function test_queue_will_only_recreate_a_known_idempotent_probe_once(): void
    {
        $this->asAdmin('administrator-techniczny');
        $probe = (string) Str::uuid();
        $other = (string) Str::uuid();
        foreach ([$probe => RecordQueueProbe::class, $other => 'FinanceWorker'] as $uuid => $class) {
            DB::table('failed_jobs')->insert([
                'uuid' => $uuid, 'connection' => 'database', 'queue' => 'portal-system', 'exception' => 'Próba testowa',
                'payload' => json_encode(['displayName' => $class, 'data' => ['commandName' => $class]], JSON_THROW_ON_ERROR), 'failed_at' => now(),
            ]);
        }
        $this->get(route('admin.queues'))->assertOk()->assertSee('Ponów próbę kontrolną')->assertDontSee('FinanceWorker');
        $this->post(route('admin.queues.probe', $other))->assertUnprocessable();
        $this->post(route('admin.queues.probe', $probe))->assertRedirect(route('admin.queues'));
        $this->post(route('admin.queues.probe', $probe))->assertConflict();
        $this->assertDatabaseCount('jobs', 1);
        $this->get(route('admin.audit.export'))->assertForbidden();
    }

    public function test_operation_tracks_reviewer_without_publishing_a_listing(): void
    {
        $operator = $this->asAdmin('moderator');
        $owner = $this->account('Właściciel oferty', 'oferta-centrum@example.test');
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(),
            'owner_id' => $owner->id, 'title' => 'Ogłoszenie do sprawdzenia', 'description' => 'Treść robocza do potwierdzenia.',
            'category_id' => DB::table('categories')->value('id'), 'location_id' => DB::table('locations')->value('id'),
            'status' => 'awaiting_moderation', 'moderation_status' => 'pending',
        ]);
        $this->get(route('admin.operations', ['source' => 'listing']))->assertOk()->assertSee('Ogłoszenie do sprawdzenia');
        $this->get(route('admin.operations', ['source' => 'finance-claim']))->assertForbidden();
        $this->get(route('admin.operations.show', ['listing', $listing->public_id]))->assertOk()->assertSee('Otwórz sprawę w module');
        $this->post(route('admin.operations.update', ['listing', $listing->public_id]), [
            'assignee' => $operator->public_id, 'stage' => 'working', 'priority' => 'high', 'note' => 'Sprawdzam zgodność kategorii.',
        ])->assertRedirect();
        $this->assertDatabaseHas('admin_operations', ['source_key' => $listing->public_id, 'priority' => 'high', 'assignee_id' => $operator->id]);
        $this->assertSame('awaiting_moderation', $listing->refresh()->status);
    }

    public function test_bulk_moderation_requires_an_actor_bound_current_preview(): void
    {
        $this->asAdmin('moderator');
        $owner = $this->account('Właściciel oferty', 'oferta-operacja@example.test');
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'title' => 'Zgłoszona oferta',
            'description' => 'Treść robocza do potwierdzenia.', 'category_id' => DB::table('categories')->value('id'),
            'status' => 'awaiting_moderation', 'moderation_status' => 'pending',
        ]);
        $input = ['listing_ids' => [$listing->public_id], 'action' => 'approve', 'reason' => 'Zweryfikowano treść ogłoszenia.'];
        $this->post(route('admin.listings.bulk'), $input + ['confirm' => '1'])->assertSessionHasErrors('approval');
        $preview = $this->post(route('admin.listings.bulk.preview'), $input)->assertOk()->assertSee('Zgłoszona oferta');
        $this->assertSame('awaiting_moderation', $listing->refresh()->status);
        $this->post(route('admin.listings.bulk'), ['approval' => $preview->viewData('approval'), 'confirm' => '1'])->assertRedirect(route('admin.listings.index'));
        $this->assertSame('approved', $listing->refresh()->status);
        $this->post(route('admin.listings.bulk'), ['approval' => $preview->viewData('approval'), 'confirm' => '1'])->assertSessionHasErrors('decision');
        $this->assertDatabaseHas('admin_audit_events', ['operation' => 'listing.bulk.approve']);
    }

    private function asAdmin(string $role): User
    {
        $actor = $this->account('Operator testu', 'operator-panel@example.test');
        $roleId = (Role::query()->where('slug', $role)->first() ?? Role::forceCreate(['slug' => $role, 'name' => $role]))->id;
        $actor->roles()->attach($roleId);
        $this->withoutVite()->actingAs($actor)->withSession([
            'identity.version' => $actor->auth_version, 'identity.factor' => true, 'identity.confirmed' => now()->timestamp,
        ]);

        return $actor;
    }

    private function account(string $name, string $address): User
    {
        return User::forceCreate([
            'name' => $name, 'email' => $address, 'password' => 'Test hasło 123!',
            'email_verified_at' => now(), 'two_factor_secret' => app(Totp::class)->secret(),
        ]);
    }
}
