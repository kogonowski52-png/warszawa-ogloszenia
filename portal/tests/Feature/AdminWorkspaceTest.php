<?php

namespace Tests\Feature;

use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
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
