<?php

namespace Tests\Feature;

use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsData;
use App\Modules\Cms\CmsFeedFetcher;
use App\Modules\Cms\CmsFeeds;
use App\Modules\Cms\CmsHttpsFeed;
use App\Modules\Cms\CmsLegal;
use App\Modules\Cms\CmsNewsletterWork;
use App\Modules\Cms\CmsWorkflow;
use App\Modules\Cms\EditorialMail;
use App\Modules\Cms\SendCmsNewsletter;
use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Totp;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CmsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    private function actor(string $role): User
    {
        $actor = User::forceCreate([
            'name' => 'Konto redakcyjne', 'email' => Str::random(10).'@example.test', 'password' => 'redakcja-etap15-test',
            'email_verified_at' => now(), 'two_factor_secret' => app(Totp::class)->secret(),
        ]);
        $actor->roles()->attach(DB::table('roles')->where('slug', $role)->value('id'));

        return $actor;
    }

    private function sign(User $actor): void
    {
        $this->actingAs($actor)->withSession(['identity.version' => $actor->auth_version,
            'identity.factor' => true, 'identity.confirmed' => time(), 'identity.admin_last' => time()]);
    }

    private function body(string $title): array
    {
        return ['title' => $title, 'lead' => 'Lead materiału przygotowanego do kontroli redakcyjnej.',
            'blocks' => [['type' => 'paragraph', 'text' => '<strong>Dosłowny zapis znacznika</strong>'], ['type' => 'heading', 'text' => 'Etapy pracy']]];
    }

    public function test_editorial_routes_keep_public_projection_separate_and_enforce_actor_ownership(): void
    {
        $author = $this->actor('cms-autor');
        $other = $this->actor('cms-autor');
        $editor = $this->actor('cms-redaktor');
        $publisher = $this->actor('cms-wydawca');
        $this->sign($author);
        $this->get(route('admin.cms.create'))->assertOk()->assertSee('Treść blokowa');
        $response = $this->post(route('admin.cms.store'), $this->body('Pierwsze ogłoszenie redakcji')
            + ['type' => 'news', 'blocks_json' => json_encode($this->body('')['blocks'], JSON_THROW_ON_ERROR)]);
        $article = DB::table('cms_entries')->sole();
        $response->assertRedirect(route('admin.cms.edit', $article->public_id));
        $public = route('cms.show', ['aktualnosci', 'pierwsze-ogloszenie-redakcji']);
        $this->get($public)->assertNotFound();
        $preview = route('admin.cms.preview', [$article->public_id, 1]);
        $this->get($preview)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<strong>Dosłowny zapis znacznika</strong>')->assertDontSee('<strong>Dosłowny zapis znacznika</strong>', false);
        $this->sign($other);
        $this->get($preview)->assertNotFound();
        $this->sign($author);
        $this->post(route('admin.cms.change', [$article->public_id, 'submit']), ['version' => 1])->assertRedirect();
        $this->post(route('admin.cms.release', [$article->public_id, 'publish']), ['version' => 1])->assertForbidden();
        $this->sign($editor);
        $this->post(route('admin.cms.change', [$article->public_id, 'approve']), ['version' => 1])->assertRedirect();
        $this->sign($publisher);
        $this->post(route('admin.cms.release', [$article->public_id, 'publish']), ['version' => 1])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['user_id' => $author->id, 'type' => 'editorial.update', 'reference' => $article->public_id,
            'label' => 'Opublikowany', 'mail_due_at' => null]);
        $this->get($public)->assertOk()->assertSee('Pierwsze ogłoszenie redakcji')->assertDontSee('data-adsense-ticket', false);

        $this->sign($author);
        $this->postJson(route('admin.cms.update', $article->public_id), ['version' => 1, 'title' => 'Poufna nowa wersja'])->assertOk()->assertJsonPath('version', 2);
        $this->get($public)->assertOk()->assertSee('Pierwsze ogłoszenie redakcji')->assertDontSee('Poufna nowa wersja');
        $this->post(route('admin.cms.restore', [$article->public_id, 1]), ['version' => 2, 'reason' => 'Przywrócenie opublikowanej treści.'])->assertRedirect();
        $this->assertDatabaseCount('cms_versions', 3);
        $this->assertDatabaseHas('cms_publications', ['entry_id' => $article->id, 'title' => 'Pierwsze ogłoszenie redakcji']);
    }

    public function test_scheduled_release_is_idempotent_and_can_show_a_cancelled_event(): void
    {
        $editor = $this->actor('administrator');
        $workflow = app(CmsWorkflow::class);
        $article = $workflow->create($editor, 'event', $this->body('Spotkanie odwołane — przykład testowy') + [
            'event' => ['organizer' => 'Organizator testowy', 'venue' => 'Miejsce testowe', 'starts' => '2027-01-21T18:00', 'status' => 'cancelled'],
            'sources' => [['name' => 'Próbne zawiadomienie', 'url' => 'https://example.test/odwolanie']],
        ]);
        $workflow->change($editor, $article->public_id, 1, 'submit');
        $workflow->change($editor, $article->public_id, 1, 'approve');
        $workflow->change($editor, $article->public_id, 1, 'schedule', at: CarbonImmutable::now('UTC')->addHour());
        DB::table('cms_entries')->where('id', $article->id)->update(['scheduled_at' => now()->subMinute()]);
        $workflow->tick(hrtime(true) + 2_000_000_000);
        $workflow->tick(hrtime(true) + 2_000_000_000);
        $this->assertDatabaseCount('cms_publications', 1);
        $this->assertSame(1, DB::table('cms_events')->where('action', 'workflow.cron')->count());
        $slug = DB::table('cms_publications')->value('slug');
        $this->get(route('cms.show', ['wydarzenia', $slug]))->assertOk()->assertSee('Odwołane');
    }

    public function test_integration_is_idempotent_scoped_revocable_and_has_no_release_operation(): void
    {
        $actor = $this->actor('cms-autor');
        DB::table('cms_settings')->where('id', 1)->update(['options' => Cms::json(['api' => true])]);
        $secret = 'cm15_'.Str::random(64);
        $token = DB::table('cms_tokens')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_id' => $actor->id, 'label' => 'Próba integracji',
            'digest' => hash('sha256', $secret), 'scopes' => Cms::json(['draft.write', 'draft.read', 'draft.submit']),
            'expires_at' => now()->addDay(), 'created_at' => now()]);
        $headers = ['Authorization' => 'Bearer '.$secret, 'Idempotency-Key' => (string) Str::uuid()];
        $data = ['type' => 'guide'] + $this->body('Karta poradnika testowego');
        $draft = $this->postJson(route('cms.api.draft'), $data, $headers)->assertCreated()->assertJsonPath('state', 'draft')->json('id');
        $this->postJson(route('cms.api.draft'), $data, $headers)->assertCreated()->assertJsonPath('id', $draft);
        $this->postJson(route('cms.api.draft'), array_replace($data, ['title' => 'Inna treść']), $headers)->assertConflict();
        $this->postJson('/api/v1/cms/drafts/'.$draft.'/publish', [], $headers)->assertNotFound();
        $this->getJson(route('cms.api.topics'), $headers)->assertForbidden();
        $headers['Idempotency-Key'] = (string) Str::uuid();
        $this->postJson(route('cms.api.submit', $draft), ['version' => 1], $headers)->assertOk()->assertJsonPath('state', 'review');
        $this->get(route('cms.show', ['poradniki', 'karta-poradnika-testowego']))->assertNotFound();
        $this->assertDatabaseCount('cms_entries', 1);
        $this->assertDatabaseMissing('cms_tokens', ['digest' => $secret]);
        DB::table('cms_tokens')->where('id', $token)->update(['revoked_at' => now()]);
        $this->getJson(route('cms.api.status', $draft), $headers)->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_legal_edition_requires_independent_approval_before_replacing_registration_terms(): void
    {
        $author = $this->actor('cms-autor');
        $editor = $this->actor('administrator');
        $legal = $this->actor('administrator');
        $publisher = $this->actor('cms-wydawca');
        $workflow = app(CmsWorkflow::class);
        DB::table('cms_settings')->where('id', 1)->update(['options' => Cms::json(['legal' => true])]);
        $original = CmsLegal::account();
        $article = $workflow->create($author, 'legal', $this->body('Regulamin kontrolny redakcji') + ['legal' => [
            'document' => 'terms', 'version' => 'test-15.1', 'effective' => now('Europe/Warsaw')->subDay()->format('Y-m-d\TH:i'),
        ]]);
        $workflow->change($author, $article->public_id, 1, 'submit');
        $workflow->change($editor, $article->public_id, 1, 'approve');
        $this->sign($editor);
        $this->post(route('admin.cms.release', [$article->public_id, 'legal']), ['version' => 1, 'reason' => 'Odrębne sprawdzenie próbki.'])->assertForbidden();
        $this->sign($publisher);
        $this->post(route('admin.cms.release', [$article->public_id, 'publish']), ['version' => 1])->assertForbidden();
        $this->assertSame($original, CmsLegal::account());

        $workflow->change($legal, $article->public_id, 1, 'legal', 'Odrębna akceptacja kontrolna.');
        $workflow->change($publisher, $article->public_id, 1, 'publish');
        $terms = CmsLegal::account()['terms'];
        $this->assertSame('test-15.1', $terms['version']);
        $this->get($terms['url'])->assertOk()->assertSee('Regulamin kontrolny redakcji');

        $workflow->change($publisher, $article->public_id, 1, 'pause', 'Przywrócenie poprzedniego regulaminu.');
        $this->assertSame($original, CmsLegal::account());
        $this->assertDatabaseCount('cms_legal_editions', 1);
    }

    public function test_demo_publication_disappears_when_demo_mode_is_disabled(): void
    {
        config(['portal.demo' => true]);
        $actor = $this->actor('administrator');
        $workflow = app(CmsWorkflow::class);
        $entry = $workflow->create($actor, 'article', $this->body('Artykuł zaprezentowany demonstracyjnie'), ['origin' => 'demo']);
        foreach (['submit', 'approve', 'publish'] as $action) {
            $workflow->change($actor, $entry->public_id, 1, $action);
        }
        $url = route('cms.show', ['artykuly', DB::table('cms_publications')->value('slug')]);
        $this->get($url)->assertOk()->assertSee('Materiał demonstracyjny');
        config(['portal.demo' => false]);
        $this->get($url)->assertNotFound();
    }

    public function test_feed_license_controls_the_excerpt_and_items_are_deduplicated_as_topics(): void
    {
        $sample = '<rss version="2.0"><channel><item><title>Temat z redakcji testowej</title><link>https://publisher.example.org/temat</link><guid>article-17</guid><description>Krótki wypis kontrolny</description></item></channel></rss>';
        $this->assertSame('', CmsFeeds::parse($sample, false)[0]['excerpt']);
        $fetcher = new class($sample) implements CmsFeedFetcher
        {
            public function __construct(private string $sample) {}

            public function read(string $url, int $timeoutMilliseconds): string
            {
                return $this->sample;
            }
        };
        $source = DB::table('cms_sources')->insertGetId(['name' => 'Próba źródła', 'url' => 'https://publisher.example.org/rss', 'licence' => 'Dane syntetyczne',
            'usage_rules' => 'Tematy do weryfikacji', 'active' => true, 'excerpt_allowed' => true]);
        $feed = new CmsFeeds($fetcher);
        $this->assertSame(1, $feed->pull(DB::table('cms_sources')->find($source), 1500));
        DB::table('cms_sources')->where('id', $source)->update(['next_at' => now()->subMinute()]);
        $this->assertSame(0, $feed->pull(DB::table('cms_sources')->find($source), 1500));
        $this->assertDatabaseCount('cms_topics', 1);
        $this->assertDatabaseCount('cms_entries', 0);
        $this->assertDatabaseCount('cms_publications', 0);
        $this->assertFalse(CmsHttpsFeed::globalAddress('127.0.0.1'));
        $this->assertFalse(CmsHttpsFeed::globalAddress('::1'));
        $this->assertTrue(CmsHttpsFeed::globalAddress('1.1.1.1'));
        $this->expectException(\RuntimeException::class);
        CmsFeeds::parse('<!DOCTYPE rss><rss version="2.0"/>', false);
    }

    public function test_consent_withdrawal_prevents_a_previously_queued_newsletter(): void
    {
        config(['cms.test_mail' => true]);
        Mail::fake();
        Queue::fake([SendCmsNewsletter::class]);
        $this->post(route('cms.newsletter.subscribe'), ['email' => 'newsletter-15@example.test', 'consent' => '1'])->assertRedirect();
        $mail = Mail::queued(AccountMail::class)->sole();
        $code = substr($mail->actionUrl, -48);
        $this->assertDatabaseHas('cms_newsletter_links', ['digest' => hash('sha256', $code)]);
        $this->assertDatabaseMissing('cms_newsletter_links', ['digest' => $code]);
        $this->post(route('cms.newsletter.exchange'), ['token' => $code])->assertRedirect();
        $actor = $this->actor('administrator');
        $subscriber = DB::table('cms_subscribers')->sole();
        $newsletter = DB::table('cms_newsletters')->insertGetId(['public_id' => (string) Str::ulid(), 'created_by' => $actor->id, 'subject' => 'Numer kontrolny',
            'body' => Cms::json(['Pierwszy tekst newslettera.']), 'state' => 'scheduled', 'scheduled_at' => now(), 'created_at' => now()]);
        app(CmsNewsletterWork::class)->tick(hrtime(true) + 2_000_000_000);
        Queue::assertPushed(SendCmsNewsletter::class, 1);
        $this->post(route('cms.newsletter.preferences'), ['intent' => 'unsubscribe'])->assertRedirect();
        (new SendCmsNewsletter($newsletter, $subscriber->id))->handle();
        (new SendCmsNewsletter($newsletter, $subscriber->id))->handle();
        $this->assertDatabaseHas('cms_newsletter_deliveries', ['newsletter_id' => $newsletter, 'subscriber_id' => $subscriber->id, 'state' => 'skipped']);
        $this->assertDatabaseHas('cms_newsletter_consents', ['subscriber_id' => $subscriber->id, 'action' => 'withdrawn']);
        Mail::assertNothingSent();
    }

    public function test_newsletter_test_mail_uses_the_selected_template_and_queue(): void
    {
        config(['cms.test_mail' => true]);
        Mail::fake();
        $admin = $this->actor('administrator');
        $this->sign($admin);
        $this->post(route('admin.cms.newsletters.store'), [
            'subject' => 'Numer redakcji do sprawdzenia', 'body' => 'Treść przykładowego wydania.', 'template' => 'plain',
        ])->assertRedirect();
        $issue = DB::table('cms_newsletters')->sole();
        $this->post(route('admin.cms.newsletters.action', [$issue->public_id, 'test']))->assertRedirect();
        $mail = Mail::queued(EditorialMail::class)->sole();
        $this->assertSame('plain', $mail->template);
        $this->assertSame('portal-newsletter', $mail->queue);
        $this->assertTrue($mail->hasTo($admin->email));
        $this->assertStringContainsString('Treść przykładowego wydania.', $mail->render());
        $this->assertStringNotContainsString('#77490f', $mail->render());
        $this->assertStringContainsString('#77490f', (new EditorialMail('Numer kontrolny', [], 'digest'))->render());
        $this->assertDatabaseCount('cms_newsletter_deliveries', 0);
    }

    public function test_invalid_widgets_and_ambiguous_time_are_rejected(): void
    {
        $this->assertSame('2026-10-25 01:30:00', Cms::at('2026-10-25T02:30', '+01:00')->toDateTimeString());
        try {
            Cms::at('2026-10-25T02:30');
            self::fail('Powtarzająca się godzina bez przesunięcia powinna zostać odrzucona.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey('at', $error->errors());
        }
        $this->expectException(ValidationException::class);
        CmsData::from(['title' => 'Materiał', 'blocks' => [['type' => 'nieobslugiwany']]], 'article');
    }
}
