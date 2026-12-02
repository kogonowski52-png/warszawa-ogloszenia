<?php

namespace Tests\Feature;

use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'dlugie-haslo-proby-04';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config([
            'portal.features.registration' => true,
            'accounts.legal' => [
                'terms' => ['url' => 'https://example.test/terms', 'version' => 'test-terms-1'],
                'privacy' => ['url' => 'https://example.test/privacy', 'version' => 'test-privacy-1'],
            ],
        ]);
    }

    private function account(string $address, array $fields = []): User
    {
        return User::forceCreate($fields + [
            'name' => 'Konto testowe', 'email' => $address, 'password' => self::PASSWORD, 'email_verified_at' => now(),
        ]);
    }

    private function access(User $user, bool $factor = false): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => $factor, 'identity.confirmed' => now()->timestamp]);
    }

    private function putRole(User $user, string $role): void
    {
        $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());
        $user->unsetRelation('roles');
    }

    private function registration(): array
    {
        return ['name' => 'Ewa Testowa', 'email' => 'ewa@example.test', 'phone' => '+48123456789', 'account_type' => 'company',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'terms' => '1', 'privacy' => '1', 'marketing_email' => '1'];
    }

    private function code(string $secret): string
    {
        return app(Google2FA::class)->oathTotp($secret, intdiv(now()->timestamp, 30));
    }

    private function tokenFromMail(string $heading): string
    {
        $code = null;
        Mail::assertQueued(AccountMail::class, function (AccountMail $mail) use ($heading, &$code): bool {
            if ($mail->heading !== $heading || $mail->code === null) {
                return false;
            }
            $code = $mail->code;

            return true;
        });
        self::assertIsString($code);

        return $code;
    }

    public function test_registration_stores_legal_versions_and_verifies_email_once(): void
    {
        $this->post(route('register.submit'), $this->registration())->assertRedirect(route('email.notice'));
        $user = User::query()->where('email', 'ewa@example.test')->firstOrFail();
        self::assertNull($user->email_verified_at);
        self::assertTrue(Hash::check(self::PASSWORD, $user->password));
        self::assertTrue($user->roles()->where('slug', 'firma')->exists());
        $this->assertDatabaseHas('user_consents', ['user_id' => $user->id, 'kind' => 'terms', 'document_version' => 'test-terms-1']);
        $this->assertDatabaseHas('user_consents', ['user_id' => $user->id, 'kind' => 'marketing_phone', 'granted' => false]);
        $this->post(route('register.submit'), $this->registration())->assertRedirect(route('email.notice'));
        $this->assertDatabaseCount('users', 1);
        $code = $this->tokenFromMail('Potwierdź adres e-mail');
        $route = route('tokens.consume', ['purpose' => 'aktywacja', 'publicId' => $user->public_id]);
        $this->post($route, ['token' => $code])->assertRedirect(route('login'));
        self::assertNotNull($user->refresh()->email_verified_at);
        $this->post($route, ['token' => $code])->assertSessionHasErrors('token');
        $this->assertDatabaseCount('account_tokens', 0);
    }

    public function test_registration_validation_spam_and_hidden_google_control(): void
    {
        $fields = array_replace($this->registration(), ['terms' => null, 'email' => '<a>', 'password_confirmation' => 'inny', 'website' => 'spam']);
        $this->post(route('register.submit'), $fields)->assertSessionHasErrors(['terms', 'email', 'password', 'website']);
        $this->assertDatabaseCount('users', 0);
        $this->get(route('login'))->assertOk()->assertDontSee('Kontynuuj z Google');
        config(['portal.features.registration' => false]);
        $this->get(route('register'))->assertNotFound();
    }

    public function test_login_regenerates_session_checks_intended_and_logs_out(): void
    {
        $user = $this->account('login@example.test');
        $this->get(route('account.profile'))->assertRedirect(route('login'));
        $before = session()->getId();
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => self::PASSWORD, 'remember' => '1'])
            ->assertRedirect(route('account.profile'));
        self::assertNotSame($before, session()->getId());
        self::assertSame($user->auth_version, session('identity.version'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->withSession(['url.intended' => 'https://example.test/obca'])->post(route('login.attempt'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('account'));
    }

    public function test_unverified_and_blocked_accounts_and_rate_limit(): void
    {
        $user = $this->account('pending@example.test', ['email_verified_at' => null]);
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect(route('email.notice'));
        $this->get(route('account'))->assertRedirect(route('email.notice'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $user->forceFill(['status' => 'blocked'])->save();
        for ($count = 0; $count < 5; $count++) {
            $this->post(route('login.attempt'), ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        }
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => self::PASSWORD])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_reset_expiry_consumption_and_session_revocation(): void
    {
        $user = $this->account('reset@example.test');
        $this->post(route('password.request.submit'), ['email' => 'missing@example.test'])
            ->assertRedirect(route('password.request'))->assertSessionHas('notice');
        Mail::assertNothingQueued();
        $this->post(route('password.request.submit'), ['email' => $user->email])->assertRedirect(route('password.request'));
        $route = route('tokens.consume', ['purpose' => 'odzyskanie', 'publicId' => $user->public_id]);
        $token = $this->tokenFromMail('Ustaw nowe hasło');
        $password = 'nowe-haslo-proby-04';
        $fields = ['token' => $token, 'password' => $password, 'password_confirmation' => $password];
        $this->travel(31)->minutes();
        $this->post($route, $fields)->assertSessionHasErrors('token');
        self::assertTrue(Hash::check(self::PASSWORD, $user->refresh()->password));
        $this->travelBack();
        DB::table('sessions')->insert(['id' => str_repeat('a', 40), 'user_id' => $user->id, 'payload' => 'irrelevant', 'last_activity' => now()->timestamp]);
        $this->post($route, $fields)->assertRedirect(route('login'));
        self::assertTrue(Hash::check($password, $user->refresh()->password));
        $this->assertDatabaseCount('sessions', 0);
        $this->post($route, $fields)->assertSessionHasErrors('token');
    }

    public function test_email_change_requires_confirmation_and_preserves_old_email_until_verified(): void
    {
        $user = $this->account('original@example.test');
        $this->actingAs($user)->withSession(['identity.version' => $user->auth_version])
            ->post(route('security.email'), ['email' => 'new@example.test'])->assertRedirect(route('security.confirm'));
        $this->post(route('security.confirm.submit'), ['password' => self::PASSWORD])->assertRedirect(route('security.index'));
        $this->post(route('security.email'), ['email' => 'new@example.test'])->assertRedirect(route('security.index'));
        self::assertSame('original@example.test', $user->refresh()->email);
        $this->post(route('tokens.consume', ['purpose' => 'zmiana-email', 'publicId' => $user->public_id]),
            ['token' => $this->tokenFromMail('Potwierdź nowy adres e-mail')])->assertRedirect(route('login'));
        self::assertSame('new@example.test', $user->refresh()->email);
        self::assertSame(2, $user->auth_version);
    }

    public function test_factor_enrollment_recovery_code_is_one_use_and_replay_is_rejected(): void
    {
        $user = $this->account('factor@example.test');
        $this->access($user)->post(route('factor.start'))->assertRedirect(route('factor.setup'));
        $secret = session('identity.factor_setup.secret');
        $this->get(route('factor.setup'))->assertOk()->assertSee('data:image/svg+xml;base64', false);
        $used = $this->code($secret);
        $this->post(route('factor.enable'), ['code' => $used])->assertRedirect(route('security.index'));
        $recovery = session('recovery_codes')[0];
        $hashInDb = DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        self::assertNotSame($secret, $hashInDb);
        $this->access($user->refresh(), true)->post(route('logout'))->assertRedirect(route('login'));
        $login = ['email' => $user->email, 'password' => self::PASSWORD];
        $this->post(route('login.attempt'), $login)->assertRedirect(route('factor.challenge'));
        $this->assertGuest();
        $this->post(route('factor.pass'), ['code' => $used])->assertSessionHasErrors('code');
        $this->post(route('factor.pass'), ['code' => $recovery])->assertRedirect(route('account'));
        $this->assertDatabaseCount('recovery_codes', 7);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.attempt'), $login)->assertRedirect(route('factor.challenge'));
        $this->post(route('factor.pass'), ['code' => $recovery])->assertSessionHasErrors('code');
    }

    public function test_first_administrator_requires_tls_secret_mfa_and_one_installation(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'wu04-install');
        self::assertIsString($file);
        $secret = str_repeat('m', 48);
        file_put_contents($file, hash('sha256', $secret));
        config(['accounts.installation_file' => $file]);
        $url = 'https://localhost/instalacja/administrator';
        try {
            $this->get('/instalacja/administrator')->assertNotFound();
            $this->get($url)->assertOk();
            $fields = ['secret' => str_repeat('x', 48), 'name' => 'Opiekun', 'email' => 'first@example.test', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
            $this->post($url, $fields)->assertSessionHasErrors('secret');
            $this->post($url, ['secret' => $secret] + $fields)->assertRedirect();
            $this->assertDatabaseCount('users', 0);
            $secretForTotp = session('identity.installation.totp');
            $this->post($url.'/kod', ['code' => $this->code($secretForTotp)])->assertRedirect();
            $created = User::query()->firstOrFail();
            self::assertTrue($created->isSuperadmin());
            self::assertSame($secretForTotp, $created->two_factor_secret);
            self::assertNull($created->email_verified_at);
            $this->get(route('admin.home'))->assertRedirect(route('email.notice'));
            file_put_contents($file, hash('sha256', $secret));
            $this->get($url)->assertNotFound();
            $this->assertDatabaseCount('users', 1);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function test_administration_blocks_escalation_revokes_sessions_and_audits_changes(): void
    {
        $admin = $this->account('admin@example.test', ['two_factor_secret' => app(Totp::class)->secret()]);
        $this->putRole($admin, 'administrator');
        $member = $this->account('member@example.test');
        $this->access($admin)->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->access($admin, true);
        $values = ['reason' => 'Potwierdzona operacja testowa', 'acknowledged' => '1'];
        $this->post(route('admin.users.roles', $admin->public_id), $values + ['roles' => ['superadministrator']])->assertForbidden();
        $this->post(route('admin.users.roles', $member->public_id), $values + ['roles' => ['administrator']])->assertForbidden();
        $this->post(route('admin.users.roles', $member->public_id), $values + ['roles' => ['reklamodawca']])->assertRedirect();
        self::assertTrue($member->roles()->where('slug', 'reklamodawca')->exists());
        DB::table('sessions')->insert(['id' => str_repeat('b', 40), 'user_id' => $member->id, 'payload' => 'irrelevant', 'last_activity' => now()->timestamp]);
        $this->post(route('admin.users.status', $member->public_id), $values + ['status' => 'blocked'])->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertDatabaseHas('account_events', ['kind' => 'admin.user.status', 'subject_id' => $member->id, 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $member->id, 'status' => 'blocked']);
        $this->get(route('admin.users.show', $member->public_id))->assertOk()->assertSee('Zablokowane');
    }

    public function test_staff_without_private_permission_cannot_see_contact_or_manage_roles(): void
    {
        $staff = $this->account('support@example.test', ['two_factor_secret' => app(Totp::class)->secret()]);
        $this->putRole($staff, 'obsluga-klienta');
        $other = $this->account('private-address@example.test');
        DB::table('user_profiles')->insert(['user_id' => $other->id, 'phone' => '555999555']);
        $this->access($staff, true)->get(route('admin.users.index'))->assertOk()->assertDontSee($other->email);
        $this->get(route('admin.users.show', $other->public_id))->assertOk()->assertDontSee($other->email)->assertDontSee('555999555');
        $this->post(route('admin.users.roles', $other->public_id), ['roles' => ['reklamodawca'], 'reason' => 'Nieuprawniona zmiana', 'acknowledged' => '1'])->assertForbidden();
        $this->get(route('admin.settings'))->assertForbidden();
    }

    public function test_public_profile_upload_export_and_closure_never_include_other_people(): void
    {
        $user = $this->account('owner@example.test');
        $other = $this->account('not-in-export@example.test');
        $public = route('profile.public', $user->public_id);
        $this->get($public)->assertNotFound();
        $this->access($user)->post(route('account.profile.save'), ['name' => 'Własny profil', 'phone' => '123456789', 'bio' => 'Opis warszawski', 'user_id' => $other->id])->assertRedirect();
        $this->post(route('account.avatar.save'), ['image' => UploadedFile::fake()->createWithContent('wrong.png', 'invalid')])->assertSessionHasErrors('image');
        $this->post(route('account.avatar.save'), ['image' => UploadedFile::fake()->image('avatar.png', 240, 240)])->assertRedirect();
        $this->get(route('account.avatar'))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post(route('account.preferences.save'), ['is_public' => 1, 'marketing_email' => 1])->assertRedirect();
        $this->get($public)->assertOk()->assertSee('Opis warszawski')->assertDontSee('123456789')->assertDontSee($user->email);
        $this->get(route('profile.avatar', $user->public_id))->assertOk();
        $this->post(route('account.preferences.save'), [])->assertRedirect();
        $this->assertDatabaseHas('user_consents', ['user_id' => $user->id, 'kind' => 'marketing_email', 'granted' => false]);
        $this->get(route('profile.avatar', $user->public_id))->assertNotFound();
        $export = $this->post(route('security.export'))->assertDownload();
        self::assertStringContainsString($user->email, $export->streamedContent());
        self::assertStringNotContainsString($other->email, $export->streamedContent());
        $this->post(route('security.close'), ['confirm_close' => 1])->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'closed', 'name' => 'Konto zamknięte']);
        $this->assertDatabaseMissing('user_profiles', ['user_id' => $user->id]);
        $this->get($public)->assertNotFound();
    }

    public function test_company_details_are_separate_and_nip_does_not_verify_company(): void
    {
        $owner = $this->account('company@example.test', ['account_type' => 'company']);
        $fields = ['name' => 'Firma testowa', 'nip' => '1234567890', 'address' => 'Próbna 2', 'postal_code' => '00-010', 'city' => 'Warszawa',
            'contact_name' => 'Ola', 'contact_email' => 'office@example.test'];
        $this->access($owner)->post(route('account.company.save'), $fields)->assertSessionHasErrors('nip');
        $this->post(route('account.company.save'), ['nip' => '5260250274'] + $fields)->assertRedirect();
        $this->assertDatabaseHas('company_profiles', ['user_id' => $owner->id, 'nip' => '5260250274', 'verification_status' => 'unverified']);
        self::assertSame('Konto testowe', $owner->refresh()->name);
    }

    public function test_google_rejects_invalid_state_without_network(): void
    {
        config(['accounts.google_enabled' => true, 'services.google' => ['client_id' => 'ci-id', 'client_secret' => 'fixture', 'redirect' => 'https://localhost/logowanie/google/powrot']]);
        $this->post('https://localhost/logowanie/google')->assertRedirectContains('https://accounts.google.com');
        $this->get('https://localhost/logowanie/google/powrot?state=incorrect&code=fixture')->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_requires_explicit_link_for_existing_email_and_can_create_new_account(): void
    {
        config(['accounts.google_enabled' => true, 'services.google' => ['client_id' => 'ci-id', 'client_secret' => 'fixture', 'redirect' => 'https://localhost/logowanie/google/powrot']]);
        $existing = $this->account('existing@example.test');
        $google = (new GoogleUser)->setRaw(['email_verified' => true])->map(['id' => 'google-test-subject', 'name' => 'Próba Google', 'email' => $existing->email]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('setHttpClient', 'enablePKCE')->andReturnSelf();
        $provider->shouldReceive('user')->twice()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
        $intent = ['purpose' => 'login', 'user' => null, 'version' => null, 'until' => now()->addMinute()->timestamp];
        $this->withSession(['identity.google' => $intent])->get('https://localhost/logowanie/google/powrot')->assertSessionHasErrors('google');
        $this->assertDatabaseCount('oauth_identities', 0);
        $google->email = 'new-google@example.test';
        $this->withSession(['identity.google' => $intent])->get('https://localhost/logowanie/google/powrot')->assertRedirectContains('/rejestracja');
        $data = $this->registration();
        unset($data['email'], $data['password'], $data['password_confirmation']);
        $this->post(route('register.submit'), $data)->assertRedirect(route('account'));
        $oauth = User::query()->where('email', 'new-google@example.test')->firstOrFail();
        self::assertNull($oauth->password);
        self::assertNotNull($oauth->email_verified_at);
        $this->assertDatabaseHas('oauth_identities', ['user_id' => $oauth->id, 'subject' => 'google-test-subject']);
    }

    public function test_database_sessions_store_encrypted_payload_and_general_device(): void
    {
        config(['session.driver' => 'portal-database']);
        $user = $this->account('session@example.test');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android) Chrome/141')->post(route('login.attempt'), [
            'email' => $user->email, 'password' => self::PASSWORD,
        ])->assertRedirect(route('account'));
        $row = DB::table('sessions')->where('user_id', $user->id)->first();
        self::assertNotNull($row);
        self::assertSame('Chrome · Android', $row->user_agent);
        self::assertNull($row->ip_address);
        self::assertStringNotContainsString('identity.version', (string) base64_decode($row->payload));
    }

    public function test_superadmin_delegation_enables_only_requested_permission(): void
    {
        $super = $this->account('super@example.test', ['two_factor_secret' => app(Totp::class)->secret()]);
        $this->putRole($super, 'superadministrator');
        $staff = $this->account('limited@example.test', ['two_factor_secret' => app(Totp::class)->secret()]);
        $this->putRole($staff, 'obsluga-klienta');
        $fields = ['reason' => 'Test delegacji uprawnienia', 'acknowledged' => '1'];
        $this->access($super, true)->post(route('admin.users.permissions', $staff->public_id), $fields + ['permissions' => ['users.status']])->assertRedirect();
        self::assertTrue($staff->hasPermission('users.status'));
        self::assertFalse($staff->hasPermission('users.roles'));
        $this->post(route('admin.users.permissions', $staff->public_id), $fields + ['permissions' => ['users.permissions']])->assertSessionHasErrors('permissions.0');
        $this->post(route('admin.users.status', $super->public_id), $fields + ['status' => 'blocked'])->assertForbidden();
        self::assertTrue($super->refresh()->isAvailable());
    }

    public function test_google_links_only_the_confirmed_account_and_protects_the_last_login_method(): void
    {
        config(['accounts.google_enabled' => true, 'services.google' => ['client_id' => 'ci-id', 'client_secret' => 'fixture', 'redirect' => 'https://localhost/logowanie/google/powrot']]);
        $user = $this->account('link@example.test');
        $google = (new GoogleUser)->setRaw(['email_verified' => true])->map(['id' => 'link-test-id', 'name' => 'Sesja testowa', 'email' => $user->email]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('setHttpClient', 'enablePKCE')->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
        $intent = ['purpose' => 'link', 'user' => $user->id, 'version' => $user->auth_version, 'until' => now()->addMinute()->timestamp];
        $this->access($user)->withSession(['identity.google' => $intent])->get('https://localhost/logowanie/google/powrot')->assertRedirectContains('/konto/bezpieczenstwo');
        $this->assertDatabaseHas('oauth_identities', ['user_id' => $user->id, 'subject' => 'link-test-id']);

        $user->forceFill(['password' => null])->save();
        $this->delete(route('google.disconnect'))->assertForbidden();
        $user->forceFill(['password' => self::PASSWORD])->save();
        $this->delete(route('google.disconnect'))->assertRedirect(route('security.index'));
        $this->assertDatabaseCount('oauth_identities', 0);
    }
}
