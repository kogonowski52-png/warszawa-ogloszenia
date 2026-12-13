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
