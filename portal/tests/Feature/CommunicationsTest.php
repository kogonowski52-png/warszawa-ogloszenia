<?php

namespace Tests\Feature;

use App\Modules\Identity\AccountAudit;
use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Messaging\CommunicationRetention;
use App\Modules\Messaging\MessageFiles;
use App\Modules\Notifications\DeliverNotificationMail;
use App\Modules\Notifications\ListingNotices;
use App\Modules\Notifications\NotificationMailWork;
use App\Modules\Notifications\NotificationPreferences;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Notifications\PortalAnnouncements;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CommunicationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Cache::forget('communications.settings');
    }

    private function account(string $label, bool $company = false, bool $verified = true, bool $admin = false): User
    {
        $user = User::forceCreate(['name' => ucfirst($label), 'email' => $label.'@example.test', 'password' => 'izolowane-haslo-proby-07',
            'email_verified_at' => $verified ? now() : null, 'account_type' => $company ? 'company' : 'private',
            'two_factor_secret' => $admin ? app(Totp::class)->secret() : null]);
        if ($admin) {
            $user->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        }

        return $user;
    }

    private function asAccount(User $user): self
    {
        return $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => (bool) $user->two_factor_secret, 'identity.confirmed' => now()->timestamp]);
    }

    private function offer(User $owner, string $title = 'Serwis lamp w Warszawie'): Listing
    {
        return Listing::forceCreate(['public_id' => (string) Str::ulid(), 'slug' => Str::slug($title), 'owner_id' => $owner->id, 'title' => $title,
            'description' => 'Obsługa i naprawa lamp na terenie Warszawy i okolic.', 'category_id' => DB::table('categories')->where('slug', 'uslugi')->value('id'),
            'location_id' => DB::table('locations')->where('slug', 'mokotow')->value('id'), 'status' => 'published', 'price_grosze' => 29000,
            'published_at' => now()->subHour(), 'expires_at' => now()->addWeek()]);
    }

    private function start(User $buyer, Listing $listing): string
    {
        $this->asAccount($buyer)->post(route('messages.start', $listing->public_id))->assertRedirect();

        return DB::table('message_threads')->where(['initiator_id' => $buyer->id, 'listing_id' => $listing->id])->value('public_id');
    }

    public function test_start_is_authenticated_verified_scoped_and_idempotent_per_listing(): void
    {
        $owner = $this->account('owner');
        $buyer = $this->account('buyer');
        $unverified = $this->account('unverified', verified: false);
        $listing = $this->offer($owner);
        $compose = route('messages.compose', $listing->public_id);
        $this->get($compose)->assertRedirect(route('login'))->assertSessionHas('url.intended', $compose);
        $this->asAccount($unverified)->get($compose)->assertRedirect(route('email.notice'));
        $this->asAccount($owner)->post(route('messages.start', $listing->public_id))->assertForbidden();
        $thread = $this->start($buyer, $listing);
        $this->post(route('messages.start', $listing->public_id))->assertRedirect(route('messages.show', $thread));
        $this->get($compose)->assertRedirect(route('messages.show', $thread));
        $this->asAccount($owner)->get(route('messages.show', $thread))->assertNotFound();
        $next = $this->start($buyer, $this->offer($owner, 'Drugie ogłoszenie z kontekstem'));
        self::assertNotSame($thread, $next);
        $this->assertDatabaseCount('message_threads', 2)->assertDatabaseCount('message_members', 4);
        $listing->forceFill(['status' => 'expired'])->save();
        $this->post(route('messages.start', $listing->public_id))->assertNotFound();
    }

    public function test_delivery_sequence_retry_receipt_badges_and_polling_authorization(): void
    {
        $buyer = $this->account('buyer');
        $owner = $this->account('partner');
        $other = $this->account('outsider');
        $thread = $this->start($buyer, $this->offer($owner));
        $send = route('messages.send', $thread);
        $data = ['key' => (string) Str::uuid(), 'body' => '<b>Wiadomość testowa</b>', 'sender_id' => $owner->id];
        $this->postJson($send, $data)->assertOk()->assertJsonPath('position', 1);
        $this->postJson($send, $data)->assertOk()->assertJsonPath('position', 1);
        $this->postJson($send, array_replace($data, ['body' => 'Inna treść']))->assertConflict();
        $this->assertDatabaseHas('messages', ['sender_id' => $buyer->id, 'position' => 1])->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('notifications', 1);
        $poll = route('messages.poll', ['threadId' => $thread, 'after' => 0]);
        $this->asAccount($other)->getJson($poll)->assertNotFound();
        $this->postJson($send, $data)->assertNotFound();
        $this->asAccount($owner)->get(route('messages.show', $thread))->assertOk()->assertSee('<b>Wiadomość testowa</b>')->assertDontSee('<b>Wiadomość testowa</b>', false);
        $response = $this->getJson($poll)->assertOk()->assertJsonPath('messages.0.position', 1)->assertJsonMissingPath('messages.0.sender_id')
            ->assertJsonPath('badges.messages', 1)->assertJsonPath('badges.notifications', 1);
        $this->getJson($poll, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
        $this->postJson(route('messages.seen', $thread), ['position' => 1])->assertOk()->assertJsonPath('messages', 0);
        $this->postJson($send, ['key' => (string) Str::uuid(), 'body' => 'Odpowiedź', 'reply' => 1])->assertOk()->assertJsonPath('position', 2);
        $this->asAccount($buyer)->getJson(route('messages.poll', ['threadId' => $thread, 'after' => 1]))->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('read', 1)->assertJsonPath('messages.0.reply', 1)->assertJsonPath('messages.0.quote', '<b>Wiadomość testowa</b>');
    }

    public function test_photos_reuse_key_and_require_membership_even_with_a_known_url(): void
    {
        $buyer = $this->account('buyer');
        $owner = $this->account('partner');
        $other = $this->account('other');
        $thread = $this->start($buyer, $this->offer($owner));
        $data = ['key' => (string) Str::uuid(), 'image' => UploadedFile::fake()->image('warsztat.png', 128, 128)];
        $upload = route('messages.upload', $thread);
        $file = $this->post($upload, $data, ['Accept' => 'application/json'])->assertOk()->json('id');
        $this->post($upload, $data, ['Accept' => 'application/json'])->assertJsonPath('id', $file);
        $thumb = route('messages.file', [$thread, $file, 'miniatura']);
        $this->asAccount($owner)->get($thumb)->assertNotFound();
        $this->asAccount($buyer)->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'attachments' => [$file]])->assertOk();
        $this->post($upload, ['key' => (string) Str::uuid(), 'image' => UploadedFile::fake()->create('material.pdf', 5)], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->asAccount($owner)->get($thumb)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->asAccount($other)->get($thumb)->assertNotFound();
        $this->assertDatabaseCount('message_attachments', 1);
        $key = DB::table('message_attachments')->where('public_id', $file)->value('file_key');
        app(MessageFiles::class)->remove($key);
    }

    public function test_block_applies_between_accounts_and_report_exposes_only_its_scope(): void
    {
        $a = $this->account('buyer');
        $b = $this->account('owner');
        $moderator = $this->account('moderator', admin: true);
        $thread = $this->start($a, $this->offer($b));
        $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Treść objęta zgłoszeniem'])->assertOk();
        $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Poza dowodem'])->assertOk();
        $this->asAccount($b)->post(route('messages.settings', $thread), ['action' => 'block'])->assertRedirect();
        $this->post(route('messages.report', $thread), ['surface' => 'message', 'position' => 1, 'reason' => 'spam', 'note' => 'Zgłoszony fragment'])->assertRedirect();
        $report = DB::table('message_reports')->value('public_id');
        $this->get(route('admin.communications.evidence', $report))->assertForbidden();
        $this->asAccount($a)->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Po blokadzie'])->assertConflict();
        $this->post(route('messages.start', $this->offer($b, 'Oferta po blokadzie')->public_id))->assertConflict();
        $this->asAccount($moderator)->get(route('messages.show', $thread))->assertNotFound();
        $this->get(route('admin.communications.evidence', $report))->assertOk()->assertSee('Treść objęta zgłoszeniem')->assertDontSee('Poza dowodem');
        $this->post(route('admin.communications.resolve', $report), ['state' => 'confirmed', 'resolution' => 'Potwierdzono zgłoszenie testowe.'])->assertRedirect();
        $this->assertDatabaseHas('account_events', ['kind' => 'admin.messages.evidence', 'actor_id' => $moderator->id]);
        $this->asAccount($b)->delete(route('messages.unblock', $a->public_id))->assertRedirect();
        $this->assertDatabaseCount('message_blocks', 0);
    }

    public function test_archive_mute_template_search_pagination_and_rate_policy(): void
    {
        $a = $this->account('buyer');
        $b = $this->account('seller', company: true);
        $thread = $this->start($a, $this->offer($b));
        DB::table('communication_settings')->where('id', 1)->update(['settings' => '{"messages_per_minute":40}']);
        Cache::forget('communications.settings');
        for ($number = 1; $number <= 26; $number++) {
            $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Wiadomość z próby '.$number])->assertOk();
        }
        $this->getJson(route('messages.poll', ['threadId' => $thread, 'after' => 0]))->assertJsonCount(10, 'messages')->assertJsonPath('more', true);
        $this->get(route('messages.show', ['threadId' => $thread, 'before' => 3]))->assertOk()->assertSee('Wiadomość z próby 2')
            ->assertDontSee('data-position="26"', false);
        $inboxCursor = (new Cursor(['inbox_activity' => now()->toDateTimeString(), 'inbox_thread' => 1], true))->encode();
        $this->get(route('messages.show', ['threadId' => $thread, 'cursor' => $inboxCursor]))->assertOk()
            ->assertSee(route('messages.index', ['cursor' => $inboxCursor]), false);
        $this->asAccount($b)->post(route('messages.templates.save'), ['name' => 'Termin', 'body' => 'Odpowiedź firmowa'])->assertRedirect();
        $this->get(route('messages.show', $thread))->assertSee('Termin');
        $this->get(route('messages.index', ['q' => 'Serwis lamp']))->assertOk()->assertSee('Serwis lamp');
        $this->post(route('messages.settings', $thread), ['action' => 'archive'])->assertRedirect(route('messages.index'));
        $this->get(route('messages.index', ['filter' => 'archived']))->assertSee('Serwis lamp');
        $this->post(route('messages.settings', $thread), ['action' => 'mute'])->assertRedirect();
        DB::table('communication_settings')->where('id', 1)->update(['settings' => '{"messages_per_minute":2}']);
        Cache::forget('communications.settings');
        $this->asAccount($a)->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Przekroczony limit'])->assertStatus(429);
        $this->travel(2)->minutes();
        $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Ponownie aktywna rozmowa'])->assertOk();
        $this->assertDatabaseCount('notifications', 26);
    }

    public function test_notifications_preferences_declared_mail_deduplication_and_kept_security_channel(): void
    {
        Mail::fake();
        Queue::fake();
        $a = $this->account('buyer');
        $b = $this->account('seller');
        $thread = $this->start($a, $this->offer($b));
        $this->asAccount($b)->post(route('notifications.save'), ['topics' => ['messages' => ['in_app' => '1', 'email' => 'instant'], 'marketing' => ['email' => 'off']]])->assertRedirect();
        $this->asAccount($a)->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Prywatny tekst wiadomości'])->assertOk();
        $this->travel(10)->minutes();
        app(NotificationMailWork::class)->tick(PHP_INT_MAX);
        app(NotificationMailWork::class)->tick(PHP_INT_MAX);
        Queue::assertPushed(DeliverNotificationMail::class, 1);
        $job = new DeliverNotificationMail((int) DB::table('notification_deliveries')->value('id'));
        $job->handle(app(NotificationPreferences::class));
        $job->handle(app(NotificationPreferences::class));
        Mail::assertSent(AccountMail::class, static fn (AccountMail $mail): bool => $mail->hasTo($b->email)
            && $mail->heading === 'Nowa wiadomość' && ! str_contains($mail->messageBody, 'Prywatny tekst'));
        Mail::assertSentCount(1);
        $this->asAccount($b)->get(route('notifications.index'))->assertOk()->assertSee('Nowa wiadomość');
        $notice = DB::table('notifications')->value('public_id');
        $this->asAccount($a)->post(route('notifications.open', $notice))->assertNotFound();
        $this->asAccount($b)->post(route('notifications.open', $notice))->assertRedirect(route('messages.show', $thread));
        AccountAudit::record('admin.user.sessions', $b, $a);
        $this->assertDatabaseHas('notifications', ['type' => NotificationType::Security->value, 'user_id' => $b->id, 'in_app' => 1]);
    }

    public function test_repeated_outreach_is_limited_and_risky_text_remains_plain(): void
    {
        $sender = $this->account('sender');
        $body = 'Potwierdź płatność w serwisie. Podaj kod BLIK.';
        DB::table('communication_settings')->where('id', 1)->update(['settings' => '{"repeat_recipients":2}']);
        foreach (['pierwszy', 'drugi', 'trzeci'] as $index => $suffix) {
            $recipient = $this->account($suffix);
            $thread = $this->start($sender, $this->offer($recipient, 'Warszawski serwis '.$suffix));
            $response = $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => $body]);
            if ($index < 2) {
                $response->assertOk();
                $this->asAccount($recipient)->getJson(route('messages.poll', ['threadId' => $thread, 'after' => 0]))
                    ->assertJsonPath('messages.0.warn', true)->assertJsonPath('messages.0.text', $body);
            } else {
                $response->assertTooManyRequests()->assertJsonPath('message', 'Wstrzymano powtarzającą się wysyłkę do wielu osób.');
            }
        }
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_listing_favorite_and_administrative_events_use_real_state_and_retention(): void
    {
        $moderator = $this->account('admin', admin: true);
        $a = $this->account('buyer');
        $b = $this->account('seller');
        $listing = $this->offer($b);
        $thread = $this->start($a, $listing);
        $this->postJson(route('messages.send', $thread), ['key' => (string) Str::uuid(), 'body' => 'Składnik mojego eksportu'])->assertOk();
        $this->post(route('favorites.add', $listing->public_id))->assertRedirect();
        ListingLifecycle::event($listing, 'expired', 'expire');
        app(ListingNotices::class)->tick(PHP_INT_MAX);
        $this->assertDatabaseHas('notifications', ['type' => NotificationType::Favorite->value, 'user_id' => $a->id]);
        $this->assertDatabaseHas('notifications', ['type' => NotificationType::ListingExpired->value, 'user_id' => $b->id]);
        $this->asAccount($moderator)->post(route('admin.communications.draft'), ['kind' => 'maintenance', 'title' => 'Przerwa techniczna',
            'body' => 'Kontrolowana komunikacja do jednego konta.', 'audience' => 'user', 'target' => $a->public_id])->assertRedirect();
        $announcement = DB::table('portal_announcements')->value('public_id');
        $this->post(route('admin.communications.dispatch', $announcement), ['action' => 'start'])->assertSessionHasErrors('confirm');
        $this->post(route('admin.communications.dispatch', $announcement), ['action' => 'start', 'confirm' => '1'])->assertRedirect();
        app(PortalAnnouncements::class)->tick(PHP_INT_MAX);
        app(PortalAnnouncements::class)->tick(PHP_INT_MAX);
        $this->asAccount($a)->get(route('notifications.index'))->assertOk()->assertSee('Przerwa techniczna');
        self::assertStringContainsString('Składnik mojego eksportu', $this->post(route('security.export'))->assertOk()->streamedContent());
        $this->asAccount($b)->get(route('notifications.index'))->assertDontSee('Przerwa techniczna');
        DB::table('message_threads')->where('public_id', $thread)->update(['activity_at' => now()->subYears(2)]);
        app(CommunicationRetention::class)->tick(PHP_INT_MAX);
        $this->assertDatabaseMissing('message_threads', ['public_id' => $thread]);
    }

    public function test_expired_delivery_metadata_never_requeues_a_sent_notice(): void
    {
        $user = $this->account('owner');
        app(Notify::class)->record($user->id, NotificationType::Security, 'isolated');
        $id = DB::table('notification_deliveries')->insertGetId(['user_id' => $user->id, 'state' => 'sent', 'created_at' => now()->subDays(100), 'updated_at' => now()->subDays(100)]);
        DB::table('notifications')->update(['delivery_id' => $id]);
        app(CommunicationRetention::class)->tick(PHP_INT_MAX);
        $this->assertDatabaseHas('notifications', ['event_key' => 'isolated', 'mail_due_at' => null, 'delivery_id' => null]);
        app(NotificationMailWork::class)->tick(PHP_INT_MAX);
        $this->assertDatabaseCount('notification_deliveries', 0);
    }

    public function test_scheduling_waits_when_the_notification_queue_is_full(): void
    {
        Queue::fake();
        $waiting = $this->account('waiting');
        $user = $this->account('target');
        DB::table('notification_deliveries')->insert(array_fill(0, 32, [
            'user_id' => $waiting->id, 'state' => 'queued', 'created_at' => now(), 'updated_at' => now(),
        ]));
        app(Notify::class)->record($user->id, NotificationType::Security, 'isolated-backpressure');
        app(NotificationMailWork::class)->tick(PHP_INT_MAX, 1);
        Queue::assertNothingPushed();
        $this->assertDatabaseHas('notifications', ['event_key' => 'isolated-backpressure', 'delivery_id' => null]);

        DB::table('notification_deliveries')->where('user_id', $waiting->id)->orderBy('id')->limit(1)->delete();
        app(NotificationMailWork::class)->tick(PHP_INT_MAX, 1);
        Queue::assertPushed(DeliverNotificationMail::class, 1);
        $this->assertDatabaseCount('notification_deliveries', 32);
    }
}
