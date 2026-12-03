<?php

namespace Tests\Feature;

use App\Modules\Companies\CompanyData;
use App\Modules\Companies\CompanyMaintenance;
use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use stdClass;
use Tests\TestCase;

final class CompaniesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        foreach (['companies.options', 'companies.allowed_categories', 'companies.locations'] as $key) {
            Cache::forget($key);
        }
    }

    private function account(string $label, string $kind = 'private', ?string $role = null): User
    {
        $user = User::forceCreate(['name' => ucfirst($label), 'email' => $label.'@example.test', 'password' => 'izolowane-haslo-proby-08',
            'email_verified_at' => now(), 'account_type' => $kind, 'two_factor_secret' => $role !== null ? app(Totp::class)->secret() : null]);
        if ($role !== null) {
            $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());
        }

        return $user;
    }

    private function asAccount(User $user): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => (bool) $user->two_factor_secret,
            'identity.confirmed' => now()->timestamp, 'identity.admin_last' => now()->timestamp]);
    }

    private function registered(string $nip = '5260250274'): array
    {
        return ['name' => 'Pracownia lamp w Warszawie', 'nip' => $nip, 'address' => 'Dane rejestrowe prywatne 11',
            'postal_code' => '00-120', 'city' => 'Warszawa', 'contact_name' => 'Osoba z rejestru',
            'contact_email' => 'rejestr@example.test'];
    }

    private function place(): int
    {
        return DB::table('locations')->where('slug', 'mokotow')->value('id');
    }

    private function company(User $owner, string $nip = '5260250274'): stdClass
    {
        $this->asAccount($owner)->post(route('business.start'), $this->registered($nip))->assertRedirect();
        $company = DB::table('company_sites')->where('nip', $nip)->first();
        self::assertNotNull($company);
        $category = DB::table('categories')->where('slug', 'elektrycy')->value('id');
        foreach ([
            1 => ['name' => 'Pracownia lamp', 'tagline' => 'Oświetlenie na wymiar'],
            2 => ['legal_form' => 'sole'],
            3 => ['category_id' => $category, 'specialties' => 'Renowacja oświetlenia'],
            4 => ['location_id' => $this->place(), 'address' => 'Adres do szuflady 3', 'show_address' => false, 'areas' => [$this->place()]],
            5 => ['phone' => '+48123456789', 'website' => 'https://oswietlenie.example.test'],
            7 => ['description' => 'Naprawiamy stare lampy i planujemy oświetlenie dla domów w Warszawie.'],
            9 => ['hours_mode' => 'always', 'weekly' => [1 => '09:00-17:00']],
        ] as $step => $fields) {
            $this->post(route('business.wizard.save', [$company->public_id, $step]), $fields)->assertRedirect()->assertSessionHasNoErrors();
        }

        return DB::table('company_sites')->find($company->id);
    }

    private function publish(User $owner, User $moderator, stdClass $company): stdClass
    {
        $this->asAccount($owner)->post(route('business.wizard.save', [$company->public_id, 10]))->assertRedirect()->assertSessionHasNoErrors();
        $version = DB::table('company_sites')->where('id', $company->id)->value('draft_version');
        $this->asAccount($moderator)->get(route('admin.companies.show', $company->public_id))->assertOk();
        $this->post(route('admin.companies.moderate', $company->public_id),
            ['action' => 'approve', 'reason' => 'Kompletna wizytówka warsztatu.', 'version' => $version])->assertRedirect();

        return DB::table('company_sites')->find($company->id);
    }

    private function inquiry(User $customer, stdClass $company): string
    {
        $key = (string) Str::uuid();
        $form = ['key' => $key, 'mode' => 'quote', 'body' => 'Potrzebuję wyceny renowacji starej lampy.', 'budget' => '450,50', 'location_id' => $this->place()];
        $this->asAccount($customer)->post(route('companies.contact', $company->public_id), $form)->assertRedirect()->assertSessionHasNoErrors();
        $thread = DB::table('message_threads')->where('company_site_id', $company->id)->value('public_id');
        $this->post(route('companies.contact', $company->public_id), $form)->assertRedirect(route('messages.show', $thread));
        $this->assertDatabaseCount('company_inquiries', 1)->assertDatabaseHas('company_inquiries', ['budget_grosze' => 45050]);

        return $thread;
    }

    public function test_legacy_registration_is_reused_and_catalog_publishes_only_moderated_data(): void
    {
        $owner = $this->account('wlasciciel', 'company');
        DB::table('company_profiles')->insert(['user_id' => $owner->id] + $this->registered());
        $moderator = $this->account('administrator', role: 'administrator');
        $company = $this->company($owner);
        $this->assertDatabaseCount('company_profiles', 1);
        $this->get(CompanyData::url($company))->assertNotFound();
        $this->post(route('business.entries.save', [$company->public_id, 'service']), ['title' => 'Renowacja żyrandoli', 'price_mode' => 'from', 'from' => '240,00'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('business.entries.save', [$company->public_id, 'price']), ['title' => 'Przegląd lampy', 'price_mode' => 'fixed', 'from' => '90'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('business.entries.save', [$company->public_id, 'project']), ['title' => 'Odnowiona sala koncertowa'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('business.entries.save', [$company->public_id, 'branch']), ['title' => 'Warsztat w dzielnicy', 'location_id' => $this->place(),
            'address' => 'PRYWATNY ADRES ODDZIAŁU', 'show_address' => false])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('business.image.upload', $company->public_id), ['kind' => 'cover', 'rights' => 1, 'image' => UploadedFile::fake()->image('pracownia.jpg', 900, 400)])->assertRedirect()->assertSessionHasNoErrors();
        $asset = DB::table('company_assets')->where('company_id', $company->id)->value('public_id');
        $image = route('companies.image', [$company->public_id, $asset, 'miniatura']);
        $this->get($image)->assertNotFound();
        $company = $this->publish($owner, $moderator, $company);
        $this->get(CompanyData::url($company))->assertOk()->assertSee('Renowacja żyrandoli')->assertSee('Odnowiona sala koncertowa')->assertSee('Przegląd lampy')
            ->assertSee('Warsztat w dzielnicy')->assertDontSee('Dane rejestrowe prywatne')->assertDontSee('PRYWATNY ADRES ODDZIAŁU')->assertDontSee('Adres do szuflady');
        $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('companies.index', ['lokalizacja' => 'mokotow', 'otwarte' => 1, 'portfolio' => 1]))->assertOk()->assertSee('Pracownia lamp');
        $this->get(route('companies.index', ['zweryfikowane' => 1]))->assertOk()->assertSee('Brak firm');
        $this->asAccount($owner)->post(route('business.wizard.save', [$company->public_id, 1]), ['name' => 'Nazwa robocza do zatwierdzenia'])->assertRedirect();
        $this->get(CompanyData::url($company))->assertDontSee('Nazwa robocza');
        $company = $this->publish($owner, $moderator, $company);
        $this->get(route('companies.show', 'stara-nazwa-'.$company->public_id))->assertStatus(301)->assertRedirect(CompanyData::url($company));
        config(['portal.seo.index' => true, 'search.maps.enabled' => true]);
        $this->get(CompanyData::url($company))->assertSee('application/ld+json', false)->assertSee('Organization');
        $bounds = ['firma' => $company->public_id, 'south' => 52.15, 'north' => 52.31, 'west' => 20.95, 'east' => 21.17];
        $this->getJson(route('companies.map', $bounds))->assertOk()->assertJsonPath('points.0.title', $company->name);
        $this->get(route('companies.sitemap'))->assertOk()->assertSee(CompanyData::url($company));
        $other = $this->account('duplikat', 'company');
        $this->asAccount($other)->post(route('business.start'), $this->registered())->assertSessionHasErrors('nip');
        $this->assertDatabaseCount('company_sites', 1);
    }

    public function test_staff_only_sees_authorized_company_and_loses_access_on_removal(): void
    {
        Mail::fake();
        $owner = $this->account('wlasciciel', 'company');
        $moderator = $this->account('administrator', role: 'administrator');
        $support = $this->account('obsluga');
        $buyer = $this->account('klient');
        $outsider = $this->account('obcy');
        $company = $this->publish($owner, $moderator, $this->company($owner));
        $this->post(route('admin.companies.grant', $company->public_id), ['tier' => 'business', 'days' => 30, 'reason' => 'Sprawdzenie ograniczeń zespołu.'])->assertRedirect();
        $thread = $this->inquiry($buyer, $company);
        $inbox = route('business.inbox.show', [$company->public_id, $thread]);
        $this->get(route('messages.show', $thread))->assertOk()->assertSee('Potrzebuję wyceny');
        $this->asAccount($outsider)->get($inbox)->assertNotFound();
        DB::table('message_templates')->insert(['user_id' => $owner->id, 'name' => 'Szablon prywatny właściciela', 'body' => 'Poza skrzynką firmy.']);
        $template = route('business.inbox.template', $company->public_id);
        $payload = ['action' => 'save', 'name' => 'Wycena pracowni', 'body' => 'Proszę przesłać zdjęcie do wyceny.'];
        $this->post($template, $payload)->assertNotFound();
        $this->asAccount($owner)->post($template, $payload)->assertRedirect();
        $this->asAccount($owner)->post(route('business.team.invite', $company->public_id), ['kind' => 'team', 'email' => $support->email, 'role' => 'support'])->assertRedirect();
        $invite = DB::table('company_invites')->value('public_id');
        $token = null;
        Mail::assertQueued(AccountMail::class, function (AccountMail $mail) use ($support, &$token): bool {
            if ($mail->hasTo($support->email) && $mail->actionUrl !== null) {
                $token = parse_url($mail->actionUrl, PHP_URL_FRAGMENT);

                return strlen($token) === 48;
            }

            return false;
        });
        $this->asAccount($outsider)->post(route('companies.invite.accept', $invite), ['token' => $token])->assertNotFound();
        $this->asAccount($support)->post(route('companies.invite.accept', $invite), ['token' => $token])->assertRedirect(route('business.dashboard', $company->public_id));
        $this->get(route('business.team', $company->public_id))->assertNotFound();
        $this->get(route('business.wizard', [$company->public_id, 2]))->assertNotFound();
        $this->get($inbox)->assertOk()->assertSee('Potrzebuję wyceny')->assertSee('Wycena pracowni')->assertDontSee('Szablon prywatny właściciela');
        $this->post(route('business.inbox.actions', [$company->public_id, $thread]), ['action' => 'assign', 'assignee' => $support->public_id])->assertRedirect();
        $this->get($inbox)->assertSee('Historia przydziałów')->assertSee('Przydzielono · Obsluga');
        $this->post(route('business.inbox.actions', [$company->public_id, $thread]), ['action' => 'note', 'note' => 'Prywatna notatka wewnętrzna'])->assertRedirect();
        $this->post(route('business.inbox.reply', [$company->public_id, $thread]), ['key' => (string) Str::uuid(), 'body' => 'Możemy wykonać renowację w tym tygodniu.'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['operator_id' => $support->id, 'sender_id' => $owner->id]);
        $this->asAccount($buyer)->get(route('messages.show', $thread))->assertOk()->assertSee('Możemy wykonać renowację')->assertDontSee('Prywatna notatka');
        $update = route('business.team.member', [$company->public_id, $support->public_id]);
        $this->asAccount($owner)->post($update, ['action' => 'permissions', 'role' => 'support', 'limited' => 1,
            'capabilities' => ['inquiries']])->assertRedirect();
        $this->asAccount($support)->get($inbox)->assertOk()->assertDontSee('Potrzebuję wyceny')->assertDontSee('Wycena pracowni');
        $this->getJson(route('business.inbox.poll', [$company->public_id, $thread]))->assertNotFound();
        $this->asAccount($owner)->post($update, ['action' => 'remove'])->assertRedirect();
        $this->asAccount($support)->get($inbox)->assertNotFound();
        $this->getJson(route('business.inbox.poll', [$company->public_id, $thread]))->assertNotFound();
    }

    public function test_reviews_affect_rank_only_after_moderation_and_appeals_change_it(): void
    {
        $owner = $this->account('wlasciciel', 'company');
        $moderator = $this->account('moderator', role: 'moderator');
        $buyer = $this->account('klient');
        $other = $this->account('obcy');
        $company = $this->publish($owner, $moderator, $this->company($owner));
        $this->inquiry($buyer, $company);
        $form = ['rating' => 4, 'body' => 'Usługa wykonana terminowo i zgodnie z oczekiwaniami.', 'experience' => 1, 'scores' => ['timing' => 5]];
        $this->asAccount($owner)->post(route('companies.review.save', $company->public_id), $form)->assertForbidden();
        $this->asAccount($buyer)->post(route('companies.review.save', $company->public_id), $form)->assertRedirect();
        $review = DB::table('company_reviews')->where('company_id', $company->id)->first();
        $this->assertDatabaseHas('company_reviews', ['id' => $review->id, 'basis' => 'portal_contact', 'state' => 'pending']);
        $this->assertDatabaseHas('company_sites', ['id' => $company->id, 'rating_count' => 0]);
        $this->get(CompanyData::url($company))->assertDontSee($form['body']);
        $this->asAccount($moderator)->get(route('admin.companies.review', $review->public_id))->assertOk();
        $decision = route('admin.companies.review.decision', $review->public_id);
        $this->post($decision, ['action' => 'publish', 'reason' => 'Treść spełnia zasady portalu.'])->assertRedirect();
        $this->assertDatabaseHas('company_sites', ['id' => $company->id, 'rating_count' => 1, 'rating_total' => 4]);
        $this->asAccount($owner)->post(route('business.reviews.answer', [$company->public_id, $review->public_id]), ['answer' => 'Dziękujemy za opinię o naszej pracowni.'])->assertRedirect();
        $this->asAccount($moderator)->post($decision, ['action' => 'accept_answer', 'reason' => 'Odpowiedź jest zgodna z zasadami.'])->assertRedirect();
        $this->get(CompanyData::url($company))->assertSee('Dziękujemy za opinię')->assertSee('Kontakt przez portal');
        $report = route('companies.report.save', $company->public_id);
        $this->asAccount($other)->post($report, ['kind' => 'review_report', 'review' => $review->public_id, 'note' => 'Proszę o sprawdzenie upublicznionej treści.'])->assertRedirect();
        $case = DB::table('company_cases')->where('kind', 'review_report')->value('public_id');
        $this->asAccount($moderator)->post(route('admin.companies.case.decision', $case), ['action' => 'approved', 'reason' => 'Uwzględniono zgłoszenie dotyczące treści.'])->assertRedirect();
        $this->assertDatabaseHas('company_sites', ['id' => $company->id, 'rating_count' => 0]);
        $data = ['kind' => 'review_appeal', 'review' => $review->public_id, 'note' => 'Proszę o ponowne rozpatrzenie tej opinii.'];
        $this->asAccount($other)->post($report, $data)->assertNotFound();
        $this->asAccount($buyer)->post($report, $data)->assertRedirect();
        $appeal = DB::table('company_cases')->where('kind', 'review_appeal')->value('public_id');
        $this->asAccount($moderator)->post(route('admin.companies.case.decision', $appeal), ['action' => 'approved', 'reason' => 'Ponowna ocena potwierdziła zgodność opinii.'])->assertRedirect();
        $this->assertDatabaseHas('company_sites', ['id' => $company->id, 'rating_count' => 1])->assertDatabaseCount('company_reviews', 1);
    }

    public function test_registry_verification_ownership_and_plan_expiration_preserve_data(): void
    {
        $owner = $this->account('wlasciciel', 'company');
        $admin = $this->account('administrator', role: 'administrator');
        $moderator = $this->account('moderator', role: 'moderator');
        $buyer = $this->account('klient');
        $candidate = $this->account('nabywca');
        $company = $this->publish($owner, $admin, $this->company($owner));
        $thread = $this->inquiry($buyer, $company);
        $this->asAccount($owner)->post(route('business.verification.submit', $company->public_id),
            ['note' => 'Proszę zweryfikować wpis działalności w publicznym rejestrze.'])->assertRedirect();
        $case = DB::table('company_cases')->where('kind', 'verify')->value('public_id');
        $caseUrl = route('admin.companies.case.decision', $case);
        $this->asAccount($moderator)->get(route('admin.companies.case', $case))->assertForbidden();
        $this->asAccount($admin)->get(route('admin.companies.case', $case))->assertOk();
        $this->post($caseUrl, ['action' => 'approved', 'checks' => ['registry', 'authorization', 'identity', 'phone'], 'days' => 7,
            'reason' => 'Publiczny rejestr i kontakt sprawdzono w próbie.'])->assertRedirect();
        $this->get(route('companies.index', ['zweryfikowane' => 1]))->assertOk()->assertSee('Pracownia lamp');
        $this->post(route('admin.companies.grant', $company->public_id), ['tier' => 'premium', 'days' => 1, 'reason' => 'Jednodniowe uprawnienie do próby.'])->assertRedirect();
        $this->asAccount($owner)->get(route('business.statistics', $company->public_id))->assertOk()->assertSee('Wyświetlenia wizytówki');
        $this->asAccount($buyer)->get(CompanyData::url($company))->assertOk()->assertSee('company-extended', false);
        app(CompanyMaintenance::class)->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseHas('company_daily_metrics', ['company_id' => $company->id, 'kind' => 'profile']);
        $this->travel(2)->days();
        $this->get(CompanyData::url($company))->assertOk()->assertDontSee('company-extended', false);
        $this->get(route('messages.show', $thread))->assertOk();
        $this->asAccount($candidate)->post(route('companies.report.save', $company->public_id),
            ['kind' => 'ownership', 'note' => 'Wnoszę o zmianę po przejęciu działalności i wpisu.'])->assertRedirect();
        $claim = DB::table('company_cases')->where('kind', 'ownership')->value('public_id');
        $this->asAccount($admin)->post(route('admin.companies.case.decision', $claim),
            ['action' => 'approved', 'checks' => ['registry', 'authorization'], 'reason' => 'Uprawnienie nowego właściciela sprawdzono w próbie.'])->assertRedirect();
        $this->assertDatabaseHas('company_sites', ['id' => $company->id, 'owner_id' => $candidate->id, 'verified_until' => null]);
        $this->asAccount($owner)->get(route('business.dashboard', $company->public_id))->assertNotFound();
        $this->asAccount($candidate)->get(route('business.dashboard', $company->public_id))->assertOk();
        $this->get(route('business.inbox.show', [$company->public_id, $thread]))->assertNotFound();
        $this->asAccount($buyer)->get(route('messages.show', $thread))->assertOk()->assertSee('Potrzebuję wyceny');
    }
}
