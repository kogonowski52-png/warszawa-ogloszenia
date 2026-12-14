<?php

namespace Tests\Feature;

use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Role;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class GuestPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_creates_verifies_and_publishes_only_after_moderation(): void
    {
        $this->seed();
        Mail::fake();
        $this->get(route('listings.start'))->assertOk()->assertSee('Dodajesz ogłoszenie bez zakładania konta');
        $key = session('guest_listing_key');
        $this->post(route('guest.listing.create'), [
            'key' => $key, 'email' => 'guest-listing@example.test', 'terms' => GuestSettings::TERMS,
            'category_id' => DB::table('categories')->where('slug', 'uslugi')->value('id'), 'kind' => 'service',
        ])->assertRedirect();
        $item = Listing::query()->sole();
        self::assertNull($item->owner_id);
        $this->assertDatabaseCount('users', 0);
        $this->get(route('guest.listing.wizard', [$item->public_id, 2]))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');

        $steps = [
            2 => ['title' => 'Odnowienie starych mebli', 'description' => 'Oferuję renowację drewna i starych mebli z odbiorem i dowozem u klienta.'],
            3 => ['parameters' => ['service_type' => 'Renowacja stolarska']],
            4 => [],
            5 => ['price_mode' => 'quote'],
            6 => ['location_id' => DB::table('locations')->where('slug', 'mokotow')->value('id'),
                'visibility' => 'public', 'guest_contact_name' => 'Patrycja'],
            7 => [],
            8 => ['variant' => 'standard'],
        ];
        foreach ($steps as $step => $fields) {
            $this->patchJson(route('guest.listing.save', [$item->public_id, $step]),
                ['version' => $item->refresh()->edit_version] + $fields)->assertOk();
        }
        $this->postJson(route('guest.listing.image.upload', $item->public_id),
            ['image' => UploadedFile::fake()->image('photo.jpg', 600, 400)])->assertCreated();
        $this->get(route('guest.listing.wizard', [$item->public_id, 9]))->assertOk()->assertSee('Wyślij link potwierdzający');
        $this->post(route('guest.listing.submit', $item->public_id), ['version' => $item->refresh()->edit_version])->assertNotFound();
        $this->post(route('guest.listing.link', $item->public_id))->assertRedirect(route('guest.listing.panel', $item->public_id));
        $mail = Mail::queued(AccountMail::class)->sole();
        $this->assertDatabaseHas('guest_publication_tokens', ['digest' => hash('sha256', $mail->code), 'closed_at' => null]);
        $this->get(route('guest.token'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        self::assertNull($item->refresh()->guest_verified_at);
        $this->post(route('guest.exchange'), ['token' => $mail->code])->assertRedirect(route('guest.listing.panel', $item->public_id));
        self::assertNotNull($item->refresh()->guest_verified_at);
        $this->post(route('guest.exchange'), ['token' => $mail->code])->assertRedirect(route('guest.index'));

        $panel = route('guest.listing.panel', $item->public_id);
        $this->post(route('guest.listing.submit', $item->public_id), ['version' => $item->edit_version])->assertRedirect($panel);
        self::assertSame('awaiting_moderation', $item->refresh()->status);
        $this->get(route('listing', $item->public_id))->assertNotFound();
        $moderator = User::forceCreate([
            'name' => 'Moderator', 'email' => 'reviewer@example.test', 'email_verified_at' => now(), 'password' => 'guest-tests-only',
        ]);
        $moderator->roles()->attach(Role::query()->where('slug', 'moderator')->firstOrFail());
        app(ListingLifecycle::class)->review($item, $moderator, 'approve', 'Zatwierdzono ofertę.', null);
        $this->post(route('guest.listing.act', $item->public_id), ['action' => 'publish'])->assertRedirect($panel);
        $this->get($item->refresh()->url())->assertOk()->assertSee('Odnowienie starych mebli')->assertDontSee('guest-listing@example.test');
        $this->assertDatabaseHas('listing_publications', ['listing_id' => $item->id, 'guest_owner_id' => $item->guest_owner_id, 'user_id' => null]);
        $this->post(route('guest.end'))->assertRedirect(route('guest.index'));
        $this->get($panel)->assertNotFound();
    }
}
