<?php

namespace Tests\Feature;

use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\ServiceRequests\RequestData;
use App\Modules\ServiceRequests\RequestMaintenance;
use App\Modules\ServiceRequests\RequestMatching;
use App\Modules\ServiceRequests\RequestWorkflow;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Tests\TestCase;

final class ServiceRequestsTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO_KEY = 'fbf993fc-f09e-43ba-9026-ce0925e4178c';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function account(string $name, bool $admin = false): User
    {
        $account = User::forceCreate(['name' => $name, 'email' => Str::slug($name).'@example.test', 'password' => 'izolowany-Test-Gieldy-09',
            'email_verified_at' => now(), 'account_type' => 'private', 'two_factor_secret' => $admin ? app(Totp::class)->secret() : null]);
        if ($admin) {
            $account->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        }

        return $account;
    }

    private function asUser(User $user): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => (bool) $user->two_factor_secret,
            'identity.confirmed' => now()->timestamp, 'identity.admin_last' => now()->timestamp]);
    }

    private function category(): int
    {
        return DB::table('categories')->where('slug', 'montaz-ogrodzen')->value('id');
    }

    private function location(): stdClass
    {
        return DB::table('locations')->where('slug', 'mokotow')->first();
    }

    private function company(User $owner, string $nip, string $title): stdClass
    {
        $place = $this->location();
        $id = DB::table('company_sites')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'nip' => $nip,
            'registry' => '{}', 'slug' => Str::slug($title), 'name' => $title, 'state' => 'published', 'draft_data' => '{}', 'public_data' => '{}',
            'category_id' => $this->category(), 'location_id' => $place->id, 'lat' => $place->reference_latitude, 'lng' => $place->reference_longitude,
            'verified_until' => now()->addMonth(), 'published_at' => now(), 'search_text' => '', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('company_topics')->insert(['company_id' => $id, 'category_id' => $this->category()]);

        return DB::table('company_sites')->where('id', $id)->first();
    }

    private function active(User $customer, string $title, bool $private = false): stdClass
    {
        $now = now();
        $place = $this->location();
        $id = (string) Str::ulid();
        $data = ['title' => $title, 'description' => 'Szukam firmy do montażu paneli i podmurówki w ogrodzie. Zależy mi na solidnej konstrukcji.',
            'category_id' => $this->category(), 'location_id' => $place->id, 'schedule' => 'flexible', 'public_listing' => ! $private,
            'remote_work' => false, 'budget' => ['mode' => 'fixed', 'low' => 750000, 'high' => 750000]];
        DB::table('service_requests')->insert(['public_id' => $id, 'creation_key' => (string) Str::uuid(), 'owner_id' => $customer->id, 'state' => 'active',
            'title' => $title, 'slug' => Str::slug($title), 'draft_data' => RequestData::json($data), 'public_data' => RequestData::json($data),
            'published_version' => 1, 'category_id' => $this->category(), 'location_id' => $place->id,
            'lat' => $place->reference_latitude, 'lng' => $place->reference_longitude, 'search_text' => 'montaz ogrodzenia',
            'budget_public_low' => 750000, 'budget_public_high' => 750000, 'schedule' => 'flexible', 'public_listing' => ! $private,
            'published_at' => $now, 'closes_at' => $now->copy()->addDay(), 'updated_at' => $now, 'created_at' => $now]);

        return RequestData::row($id);
    }

    private function offer(User $actor, stdClass $company, stdClass $job, int $version = 0, string $amount = '3580'): stdClass
    {
        $this->asUser($actor)->post(route('jobs.business.save', [$company->public_id, $job->public_id]), [
            'version' => $version, 'action' => 'send', 'price_mode' => 'fixed', 'rate' => 'gross', 'amount' => $amount,
            'scope' => 'Dostawa paneli oraz pełny montaż przęseł ze słupkami.', 'warranty' => 'Gwarancja 24 miesiące',
            'start_on' => now()->addDays(2)->toDateString(), 'valid_until' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('request_offers')->where(['request_id' => $job->id, 'company_id' => $company->id])->first();
    }

    public function test_guest_draft_form_images_moderation_and_public_projection(): void
    {
        $group = DB::table('categories')->where('slug', 'budowa-i-wykonczenie')->value('id');
        $key = (string) Str::uuid();
        $this->post(route('jobs.begin'), ['key' => $key])->assertRedirect();
        $id = DB::table('service_requests')->where('creation_key', $key)->value('public_id');
        $this->get(route('jobs.editor', [$id, 1]))->assertOk();
        $this->postJson(route('jobs.save', [$id, 1]), ['version' => 1, 'service_group' => $group])->assertOk()->assertJson(['version' => 2]);
        $this->postJson(route('jobs.save', [$id, 1]), ['version' => 1, 'service_group' => $group])->assertOk()->assertJson(['changed' => false]);
        $this->postJson(route('jobs.save', [$id, 2]), ['version' => 2, 'category_id' => $this->category()])->assertOk();
        $this->get(route('jobs.editor', [$id, 3]))->assertOk()->assertSee('Długość ogrodzenia');
        $this->postJson(route('jobs.save', [$id, 3]), ['version' => 3, 'parameters' => ['length' => 30]])->assertUnprocessable();
        $this->postJson(route('jobs.save', [$id, 3]), ['version' => 3, 'parameters' => ['length' => 30, 'material_type' => 'Panelowe']])->assertOk();
        $this->postJson(route('jobs.save', [$id, 4]), ['version' => 3, 'title' => 'Montaż ogrodzenia test', 'description' => str_repeat('Wykonanie z paneli. ', 4)])->assertConflict();
        $this->postJson(route('jobs.save', [$id, 4]), ['version' => 4, 'title' => 'Montaż ogrodzenia na Mokotowie',
            'description' => 'Zlecę montaż paneli na przygotowanej działce oraz osadzenie furtki wejściowej.'])->assertOk();
        $this->postJson(route('jobs.upload', $id), ['images' => [UploadedFile::fake()->image('teren.jpg', 800, 480)], 'upload_key' => self::PHOTO_KEY,
            'private' => 1, 'rights' => 1])->assertOk();
        $photo = DB::table('request_images')->first();
        $this->get(route('jobs.draft.image', [$id, $photo->public_id, 240]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('jobs.image', [$id, $photo->public_id, 240]))->assertNotFound();
        $this->postJson(route('jobs.save', [$id, 6]), ['version' => 6, 'location_id' => $this->location()->id, 'remote_work' => 0, 'address' => 'Sekretny budynek numer 113'])->assertOk();
        $this->postJson(route('jobs.save', [$id, 7]), ['version' => 7, 'budget_mode' => 'range', 'budget_from' => '9000', 'budget_to' => '8000', 'budget_visible' => 1])->assertUnprocessable();
        $this->postJson(route('jobs.save', [$id, 7]), ['version' => 7, 'budget_mode' => 'range', 'budget_from' => '8000', 'budget_to' => '9000', 'budget_visible' => 1])->assertOk();
        $this->postJson(route('jobs.save', [$id, 8]), ['version' => 8, 'schedule' => 'flexible'])->assertOk();
        $this->postJson(route('jobs.save', [$id, 9]), ['version' => 9, 'public_listing' => 1, 'verified_only' => 0, 'email' => 'ukryty@example.test', 'phone' => '501332448'])->assertOk();
        $customer = $this->account('Klient ogrodzenie');
        $this->asUser($customer)->post(route('jobs.submit', $id), ['version' => 10])->assertRedirect(route('jobs.customer', $id));
        $this->get(route('jobs.customer', $id))->assertOk()->assertSee('W moderacji');
        $this->assertDatabaseHas('service_requests', ['public_id' => $id, 'owner_id' => $customer->id, 'state' => 'pending']);
        $this->assertStringNotContainsString('ukryty@example.test', DB::table('request_private_details')->value('cipher'));
        $admin = $this->account('Administrator zlecenia', true);
        $this->asUser($admin)->get(route('jobs.admin.show', $id))->assertOk()->assertDontSee('ukryty@example.test');
        $this->get(route('jobs.admin.image', [$id, $photo->public_id, 240]))->assertNotFound();
        $this->post(route('jobs.admin.moderate', $id), ['version' => 10, 'action' => 'approve', 'reason' => 'Kompletny zakres prac.'])->assertRedirect();
        $job = RequestData::row($id);
        $this->get(RequestData::url($job))->assertOk()->assertSee('Montaż ogrodzenia na Mokotowie')
            ->assertDontSee('ukryty@example.test')->assertDontSee('Sekretny budynek')->assertDontSee($photo->public_id);
        $this->get(route('jobs.index', ['from' => '8500', 'place' => $this->location()->id, 'view' => 'list']))->assertOk()->assertSee($job->title);
        $this->get(route('jobs.index', ['photos' => 1]))->assertOk()->assertDontSee($job->title);
        $this->get(route('jobs.index', ['from' => '10000']))->assertOk()->assertDontSee($job->title);
    }

    public function test_matches_offers_immutable_selection_negotiation_and_review_basis(): void
    {
        $customer = $this->account('Klient kontrakt');
        $a = $this->account('Wykonawca pierwszy');
        $b = $this->account('Wykonawca drugi');
        $siteA = $this->company($a, '5260250274', 'Stalowe ogrodzenia');
        $siteB = $this->company($b, '9918002307', 'Zespół panelowy');
        $job = $this->active($customer, 'Profesjonalny montaż ogrodzenia');
        RequestWorkflow::queueMatches($job->id, 1);
        app(RequestMatching::class)->tick(hrtime(true) + 2_000_000_000);
        app(RequestMatching::class)->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseCount('request_matches', 2)->assertDatabaseCount('notifications', 2);
        $this->asUser($a)->get(route('jobs.business.index', $siteA->public_id))->assertOk()->assertSee('Dokładna specjalizacja');
        $offerA = $this->offer($a, $siteA, $job);
        $offerB = $this->offer($b, $siteB, $job, amount: '4700');
        $this->asUser($b)->get(route('jobs.offer.show', [$job->public_id, $offerA->public_id]))->assertNotFound();
        $this->asUser($customer)->get(route('jobs.compare', $job->public_id))->assertOk()->assertSee('Stalowe ogrodzenia')->assertSee('Zespół panelowy');
        $this->post(route('jobs.offer.note', [$job->public_id, $offerA->public_id]), ['shortlisted' => 1, 'note' => 'Poufna notatka klienta'])->assertRedirect();
        $this->post(route('jobs.offer.thread', [$job->public_id, $offerA->public_id]))->assertRedirect();
        $this->assertDatabaseHas('message_threads', ['service_request_id' => $job->id, 'request_offer_id' => $offerA->id]);
        $offerA = $this->offer($a, $siteA, $job, 1, '3650');
        $this->asUser($customer)->post(route('jobs.offer.choose', [$job->public_id, $offerA->public_id]), ['version' => 1, 'confirmed' => 1])->assertConflict();
        $this->get(route('jobs.offer.preview', [$job->public_id, $offerA->public_id]))->assertOk()->assertSee('Wersja 2');
        $this->post(route('jobs.offer.choose', [$job->public_id, $offerA->public_id]), ['version' => 2, 'confirmed' => 1])->assertRedirect();
        $this->post(route('jobs.offer.choose', [$job->public_id, $offerB->public_id]), ['version' => 1, 'confirmed' => 1])->assertConflict();
        $this->assertDatabaseHas('request_awards', ['request_id' => $job->id, 'offer_id' => $offerA->id, 'offer_version' => 2]);
        $this->asUser($b)->post(route('jobs.business.action', [$siteB->public_id, $job->public_id, 'acknowledge']))->assertNotFound();
        $this->asUser($a)->get(route('jobs.business.offer', [$siteA->public_id, $job->public_id]))->assertOk()->assertDontSee('Poufna notatka klienta');
        $this->post(route('jobs.business.action', [$siteA->public_id, $job->public_id, 'acknowledge']))->assertRedirect();
        $this->post(route('jobs.business.action', [$siteA->public_id, $job->public_id, 'report']))->assertRedirect();
        $this->assertDatabaseHas('service_requests', ['id' => $job->id, 'state' => 'submitted']);
        $this->asUser($customer)->post(route('jobs.lifecycle', [$job->public_id, 'finish']))->assertRedirect();
        $this->post(route('companies.review.save', $siteA->public_id), ['rating' => 5, 'experience' => 1, 'body' => 'Montaż przebiegł sprawnie w uzgodnionym wcześniej terminie.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('company_reviews', ['company_id' => $siteA->id, 'basis' => 'confirmed_service', 'state' => 'pending']);
    }

    public function test_contact_consent_credit_idempotency_delegation_and_complaint(): void
    {
        $customer = $this->account('Zleceniodawca testowy');
        $operator = $this->account('Właściciel firmy');
        $employee = $this->account('Delegowany pracownik');
        $outsider = $this->account('Inny pracownik');
        $admin = $this->account('Administrator kredyty', true);
        $site = $this->company($operator, '5260250274', 'Firma z kredytami');
        $options = RequestData::options();
        $options['contact_mode'] = 'credits';
        DB::table('request_market_settings')->where('id', 1)->update(['options' => RequestData::json($options)]);
        Cache::forget('jobs.settings');
        $job = $this->active($customer, 'Prywatne dane w bezpiecznym zleceniu');
        DB::table('request_private_details')->insert(['request_id' => $job->id, 'cipher' => encrypt(json_encode(['phone' => '669213444'], JSON_THROW_ON_ERROR), false), 'changed_at' => now()]);
        DB::table('company_grants')->insert(['company_id' => $site->id, 'tier' => 'pro', 'actor_id' => $admin->id, 'reason' => 'Przydział testowy zespołu.', 'starts_at' => now(), 'ends_at' => now()->addDays(10)]);
        foreach ([$employee->id => ['job_offers'], $outsider->id => ['listings']] as $id => $caps) {
            DB::table('company_members')->insert(['company_id' => $site->id, 'user_id' => $id, 'role' => 'employee', 'capabilities' => RequestData::json($caps), 'joined_at' => now()]);
        }
        $this->asUser($outsider)->get(route('jobs.business.offer', [$site->public_id, $job->public_id]))->assertNotFound();
        $this->offer($employee, $site, $job);
        $this->get(route('jobs.business.contact', [$site->public_id, $job->public_id]))->assertNotFound();
        DB::table('company_members')->where(['company_id' => $site->id, 'user_id' => $employee->id])->update(['revoked_at' => now()]);
        $this->get(route('jobs.business.offer', [$site->public_id, $job->public_id]))->assertNotFound();
        $this->asUser($operator)->get(route('jobs.business.contact', [$site->public_id, $job->public_id]))->assertNotFound();
        $this->asUser($customer)->post(route('jobs.consent', [$job->public_id, $site->public_id]), ['fields' => ['phone']])->assertRedirect();
        $grant = ['key' => (string) Str::uuid(), 'kind' => 'contact', 'source' => 'administration', 'units' => 1, 'days' => 30, 'reason' => 'Test ograniczonego przydziału.'];
        $this->asUser($admin)->post(route('jobs.admin.grant', $site->public_id), $grant)->assertRedirect();
        $this->post(route('jobs.admin.grant', $site->public_id), $grant)->assertRedirect();
        $this->assertDatabaseCount('lead_grants', 1);
        $target = [$site->public_id, $job->public_id];
        $this->asUser($operator)->get(route('jobs.business.contact', $target))->assertOk()->assertDontSee('669213444');
        $this->post(route('jobs.business.unlock', $target), ['confirmed' => 1])->assertRedirect();
        $this->post(route('jobs.business.unlock', $target), ['confirmed' => 1])->assertRedirect();
        $this->assertDatabaseHas('lead_grants', ['available' => 0, 'reserved' => 0])->assertDatabaseCount('lead_ledger', 5);
        $this->get(route('jobs.business.contact', $target))->assertOk()->assertSee('669213444')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->post(route('jobs.business.case', $target), ['kind' => 'contact', 'reason' => 'Numer nie był aktywny w momencie sprawdzenia.'])->assertRedirect();
        $case = DB::table('request_reports')->value('public_id');
        $this->asUser($admin)->post(route('jobs.admin.decide', $case), ['state' => 'upheld', 'reason' => 'Weryfikacja potwierdziła brak poprawnego kontaktu.', 'refund' => 1])->assertRedirect();
        $this->assertDatabaseHas('lead_grants', ['available' => 1])->assertDatabaseHas('lead_access', ['kind' => 'contact', 'state' => 'returned']);
        $this->asUser($operator)->get(route('jobs.business.contact', $target))->assertNotFound();
    }

    public function test_invitation_and_public_seo_exclude_private_and_expired_requests(): void
    {
        config(['portal.seo.index' => true, 'search.maps.enabled' => true]);
        $owner = $this->account('Klient zaproszeń');
        $companyA = $this->account('Pierwszy adresat');
        $companyB = $this->account('Drugi adresat');
        $a = $this->company($companyA, '5260250274', 'Firma zaproszona');
        $b = $this->company($companyB, '9918002307', 'Firma bez zaproszenia');
        $private = $this->active($owner, 'Prace w projekcie prywatnym', private: true);
        $public = $this->active($owner, 'Prace w projekcie publicznym');
        DB::table('service_requests')->where('id', $public->id)->update(['closes_at' => now()->subMinute()]);
        RequestWorkflow::queueMatches($private->id, 1);
        app(RequestMatching::class)->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseCount('request_matches', 2)->assertDatabaseCount('notifications', 0);
        $this->asUser($owner)->post(route('jobs.invite', [$private->public_id, $a->public_id]))->assertRedirect();
        $this->post(route('jobs.invite', [$private->public_id, $a->public_id]))->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);
        $this->asUser($companyA)->get(route('jobs.business.offer', [$a->public_id, $private->public_id]))->assertOk()->assertSee($private->title);
        $this->asUser($companyB)->get(route('jobs.business.offer', [$b->public_id, $private->public_id]))->assertNotFound();
        $this->get(RequestData::url($private))->assertNotFound();
        $this->get(RequestData::url($public))->assertNotFound();
        $this->get(route('jobs.sitemap'))->assertOk()->assertDontSee($private->public_id)->assertDontSee($public->public_id);
        $this->getJson(route('jobs.map', ['south' => 52.12, 'north' => 52.29, 'west' => 20.96, 'east' => 21.1]))
            ->assertOk()->assertJson(['count' => 0, 'points' => []]);
        $this->get(route('jobs.landing', 'ogrodzenia'))->assertMovedPermanently()->assertRedirect(route('jobs.landing', 'montaz-ogrodzen'));
        app(RequestMaintenance::class)->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseHas('service_requests', ['id' => $public->id, 'state' => 'expired']);
        $this->assertDatabaseHas('request_events', ['request_id' => $public->id, 'kind' => 'expired']);
    }

    public function test_rejected_revision_keeps_previous_publication_and_can_be_appealed(): void
    {
        $owner = $this->account('Klient odwołania');
        $admin = $this->account('Moderator odwołania', true);
        $job = $this->active($owner, 'Prace przed zatwierdzoną publikacją');
        DB::table('service_requests')->where('id', $job->id)->update(['review_state' => 'pending', 'draft_version' => 2]);
        DB::table('request_revisions')->insert(['request_id' => $job->id, 'version' => 2, 'author_id' => $owner->id,
            'snapshot' => RequestData::json(['title' => 'Wersja do odrzucenia']), 'created_at' => now()]);
        $this->asUser($admin)->post(route('jobs.admin.moderate', $job->public_id), [
            'version' => 2, 'action' => 'reject', 'reason' => 'Rewizja wymaga wyjaśnienia zakresu.',
        ])->assertRedirect();
        $this->get(RequestData::url($job))->assertOk()->assertSee($job->title)->assertDontSee('Wersja do odrzucenia');
        $this->asUser($owner)->post(route('jobs.case', $job->public_id), ['kind' => 'appeal', 'reason' => 'Proszę o ponowne sprawdzenie rewizji.'])->assertRedirect();
        $case = DB::table('request_reports')->where('request_id', $job->id)->value('public_id');
        $this->asUser($admin)->post(route('jobs.admin.evidence', $case), ['purpose' => 'Porównanie treści odrzuconej rewizji.'])->assertOk();
        $this->post(route('jobs.admin.decide', $case), ['state' => 'details', 'reason' => 'Opisz uzgodniony zakres wykonania.'])->assertRedirect();
        $this->asUser($owner)->post(route('jobs.case', $job->public_id), ['kind' => 'appeal', 'reason' => 'Uzupełniam szczegóły w tej samej sprawie.'])->assertRedirect();
        $this->assertDatabaseCount('request_reports', 1)->assertDatabaseHas('request_reports', ['public_id' => $case, 'state' => 'open']);
    }

    public function test_estimate_calculates_fractional_units_and_declines_invalid_total(): void
    {
        $buyer = $this->account('Nabywca wyceny');
        $seller = $this->account('Wykonawca wyceny');
        $company = $this->company($seller, '5260250274', 'Kosztorysy Warszawa');
        $job = $this->active($buyer, 'Zlecenie z precyzyjnym kosztorysem');
        $url = route('jobs.business.save', [$company->public_id, $job->public_id]);
        $request = ['version' => 0, 'action' => 'send', 'price_mode' => 'fixed', 'rate' => 'gross',
            'scope' => 'Wycena przygotowania krótkiego odcinka ogrodzenia.', 'valid_until' => now()->addWeek()->toDateString(),
            'items' => [
                ['name' => 'Montaż', 'unit' => 'mb', 'quantity' => '0,500', 'price' => '25,01', 'group' => 'labor', 'vat' => '23'],
                ['name' => 'Upust', 'unit' => 'mb', 'quantity' => '0,500', 'price' => '10,01', 'group' => 'discount'],
            ]];
        $this->asUser($seller)->postJson($url, $request + ['amount' => '7,49'])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->post($url, $request + ['amount' => '7,50'])->assertRedirect()->assertSessionHasNoErrors();
        $stored = RequestData::decode(DB::table('request_offer_versions')->value('snapshot'));
        self::assertSame(1251, $stored['items'][0]['value']);
        self::assertSame(501, $stored['items'][1]['value']);
        self::assertSame(750, $stored['total']);
        $offer = DB::table('request_offers')->value('public_id');
        $this->asUser($buyer)->get(route('jobs.offer.print', [$job->public_id, $offer]))->assertOk()->assertSee('7,50 zł');
    }

    public function test_unconfirmed_choice_restores_only_competing_live_offers(): void
    {
        $customer = $this->account('Klient z wyborem po terminie');
        $first = $this->account('Spóźniony wykonawca');
        $second = $this->account('Wykonawca z ważną ofertą');
        $firstSite = $this->company($first, '5260250274', 'Pierwsza firma przy wyborze');
        $secondSite = $this->company($second, '9918002307', 'Druga firma przy wyborze');
        $job = $this->active($customer, 'Zlecenie z terminem potwierdzenia');
        $chosen = $this->offer($first, $firstSite, $job);
        $competing = $this->offer($second, $secondSite, $job);
        $this->asUser($customer)->post(route('jobs.offer.choose', [$job->public_id, $chosen->public_id]), ['version' => 1, 'confirmed' => 1])->assertRedirect();
        $this->assertDatabaseHas('request_offers', ['id' => $competing->id, 'state' => 'rejected', 'state_before_selection' => 'sent']);
        DB::table('request_awards')->where('request_id', $job->id)->update(['confirm_by' => now()->subSecond()]);
        app(RequestMaintenance::class)->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseHas('service_requests', ['id' => $job->id, 'state' => 'active', 'active_award_id' => null]);
        $this->assertDatabaseHas('request_offers', ['id' => $chosen->id, 'state' => 'withdrawn']);
        $this->assertDatabaseHas('request_offers', ['id' => $competing->id, 'state' => 'sent', 'state_before_selection' => null]);
        $this->assertNotNull(DB::table('request_awards')->where('request_id', $job->id)->value('cancelled_at'));
    }
}
