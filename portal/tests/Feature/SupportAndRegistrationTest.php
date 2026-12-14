<?php

namespace Tests\Feature;

use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Totp;
use App\Modules\Security\AbuseSignals;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SupportAndRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_verifies_single_use_access_and_staff_notes_and_files_are_private(): void
    {
        Mail::fake();
        $this->withoutVite()->get(route('support.index'))->assertOk()->assertSee('Pomoc i kontakt');
        $this->post(route('support.create'), [
            'email' => 'guest-help@example.test', 'subject' => 'Przykładowa sprawa', 'category' => 'technical',
            'body' => 'Opis potrzebny pracownikowi pomocy.',
        ])->assertRedirect();
        $ticket = DB::table('support_tickets')->where('subject', 'Przykładowa sprawa')->firstOrFail();
        $key = $ticket->public_id;
        $this->assertNull($ticket->verified_at);
        $this->assertStringNotContainsString('example.test', $ticket->guest_email);
        $this->get(route('support.show', $key))->assertNotFound();
        $this->staff('obsluga-klienta');
        $this->get(route('admin.support.show', $key))->assertNotFound();
        auth()->logout();
        $secret = Mail::queued(AccountMail::class)->first()->code;
        $this->post(route('support.confirm', $key), ['token' => $secret])->assertRedirect(route('support.show', $key));
        $this->post(route('support.confirm', $key), ['token' => $secret])->assertSessionHasErrors('token');
        $this->get(route('support.show', $key))->assertOk()->assertSee('Opis potrzebny')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('support.transition', $key), ['action' => 'close'])->assertRedirect();
        $this->post(route('support.transition', $key), ['action' => 'reopen'])->assertRedirect();

        $this->staff('obsluga-klienta', 'pracownik2@example.test');
        $this->get(route('admin.operations', ['source' => 'support']))->assertOk()->assertSee('Przykładowa sprawa');
        $this->post(route('admin.support.reply', $key), ['kind' => 'reply', 'body' => 'Odpowiedź od obsługi.'])->assertRedirect();
        $this->post(route('admin.support.reply', $key), [
            'kind' => 'note', 'body' => 'Prywatna notatka w sprawie.', 'image' => UploadedFile::fake()->image('photo.png', 100, 100),
        ])->assertRedirect();
        $post = DB::table('support_posts')->where('kind', 'note')->firstOrFail();
        try {
            $this->get(route('admin.support.file', [$key, $post->public_id]))->assertOk()->assertDownload('zalacznik.webp');
            $this->get(route('support.show', $key))->assertOk()->assertSee('Odpowiedź od obsługi.')->assertDontSee('Prywatna notatka');
            $this->get(route('support.file', [$key, $post->public_id]))->assertNotFound();
            $this->withSession(['support.access' => null])->get(route('support.show', $key))->assertNotFound();
        } finally {
            File::delete(storage_path('app/private/support/'.substr($post->image_key, 0, 2).'/'.$post->image_key.'-1600.webp'));
        }
    }

    public function test_registration_signals_need_human_decision_and_hold_can_be_released(): void
    {
        $signals = app(AbuseSignals::class);
        $user = User::forceCreate(['name' => 'Konto do weryfikacji', 'email' => 'review-help@example.test', 'password' => 'Test hasło 123!']);
        for ($i = 0; $i < 6; $i++) {
            $signals->observe('verification-failure', $user->public_id, $user->id);
        }
        $row = DB::table('registration_cases')->where('subject_id', $user->id)->firstOrFail();
        $this->assertSame('elevated', $row->risk);
        $this->assertFalse(AbuseSignals::onHold($user->id));
        $this->withoutVite()->get(route('admin.registrations.show', $row->public_id))->assertRedirect(route('login'));
        $this->staff('administrator');
        $this->get(route('admin.registrations.show', $row->public_id))->assertOk()->assertSee('Powtarzane nieudane próby');
        foreach (['checking', 'held', 'released'] as $action) {
            $this->post(route('admin.registrations.decide', $row->public_id), [
                'action' => $action, 'reason' => 'Zweryfikowano aktualny stan sprawy.', 'confirm' => '1',
            ])->assertRedirect();
            $this->assertSame($action === 'held', AbuseSignals::onHold($user->id));
        }
        $this->assertSame('active', $user->refresh()->status);
        $this->assertDatabaseHas('admin_audit_events', ['object_key' => $row->public_id, 'operation' => 'registration.released']);
    }

    public function test_invalid_attachment_and_foreign_ticket_remain_inaccessible(): void
    {
        $owner = $this->staff('prywatny');
        $ticket = (string) Str::ulid();
        DB::table('support_tickets')->insert(['public_id' => $ticket, 'owner_id' => $owner->id, 'verified_at' => now(),
            'subject' => 'Prywatna sprawa', 'category' => 'account', 'state' => 'new', 'created_at' => now(), 'updated_at' => now()]);
        $this->staff('prywatny', 'inna-osoba@example.test');
        $this->get(route('support.show', $ticket))->assertNotFound();
        $this->post(route('support.reply', $ticket), ['body' => 'Test zakresu.'])->assertNotFound();
        $this->post(route('support.create'), ['subject' => 'Test załącznika', 'body' => 'Materiał testowy na izolowanej bazie.',
            'category' => 'images', 'image' => UploadedFile::fake()->createWithContent('script.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ])->assertSessionHasErrors('image');
    }

    private function staff(string $role, string $address = 'pracownik@example.test'): User
    {
        $user = User::forceCreate(['name' => 'Konto testowe', 'email' => $address, 'password' => 'Test hasło 123!',
            'email_verified_at' => now(), 'two_factor_secret' => app(Totp::class)->secret()]);
        $user->roles()->attach(DB::table('roles')->where('slug', $role)->value('id'));
        $this->actingAs($user)->withSession(['identity.version' => $user->auth_version, 'identity.factor' => true, 'identity.confirmed' => now()->timestamp]);

        return $user;
    }
}
