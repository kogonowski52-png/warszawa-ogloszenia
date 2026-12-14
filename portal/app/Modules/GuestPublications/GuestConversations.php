<?php

namespace App\Modules\GuestPublications;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Identity\AccountTokens;
use App\Modules\Listings\Listing;
use App\Modules\ServiceRequests\RequestOffers;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use stdClass;

final class GuestConversations
{
    public function form(string $listing): View
    {
        return view('guest.contact', ['listing' => self::target($listing)]);
    }

    public function start(Request $request, string $listing): RedirectResponse
    {
        $target = self::target($listing);
        GuestCaptcha::verify($request, 'contact');
        $data = $request->validate(['body' => ['required', 'string', 'min:8', 'max:1500']]);
        $sender = GuestAccess::address(GuestForms::email($request));
        if ($sender->isAvailable() && $sender->id !== $target->guest_owner_id) {
            $id = DB::transaction(static function () use ($sender, $target, $data): int {
                GuestOwner::lock($sender, verified: false);
                $scope = ['listing_id' => $target->id, 'sender_guest_id' => $sender->id];
                $existing = DB::table('guest_publication_threads')->where($scope)->lockForUpdate()->first();
                if ($existing) {
                    return $existing->id;
                }
                abort_if(DB::table('guest_publication_threads')->where('sender_guest_id', $sender->id)->where('state', 'pending')->count() >= 5, 429);

                return DB::table('guest_publication_threads')->insertGetId($scope + [
                    'public_id' => (string) Str::ulid(), 'guest_owner_id' => $target->guest_owner_id,
                    'pending_cipher' => Crypt::encryptString($data['body']), 'state' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }, 3);
            GuestAccess::issue($sender, 'contact', 'thread:'.$id);
        }

        return to_route('guest.contact.form', $listing)->with('notice', 'Sprawdź pocztę. Potwierdzenie adresu umożliwi bezpieczny kontakt.');
    }

    private static function target(string $listing): Listing
    {
        abort_unless(GuestSettings::get()['contact'], 404);

        return Listing::publicCatalog(unlisted: true)->whereNotNull('guest_owner_id')->where('public_id', $listing)->firstOrFail();
    }

    /** Called with the sender locked during a successful token exchange. */
    public static function confirm(GuestOwner $owner, string $scope): string
    {
        abort_unless(preg_match('/\Athread:([0-9]+)\z/D', $scope, $match), 404);
        $row = DB::table('guest_publication_threads')->where(['id' => (int) $match[1], 'sender_guest_id' => $owner->id])
            ->whereIn('state', ['pending', 'open'])->lockForUpdate()->firstOrFail();
        $owner->forceFill(['email_verified_at' => $owner->email_verified_at ?? now()])->save();
        if ($row->state === 'pending') {
            abort_unless(GuestSettings::get()['contact'] && Listing::publicCatalog(unlisted: true)->whereKey($row->listing_id)->exists(), 404);
            DB::table('guest_publication_threads')->where('id', $row->id)->update([
                'opened_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $row->public_id;
    }

    /** Call under the job and company row locks, after validating current offer scope. */
    public function job(stdClass $job, stdClass $offer, stdClass $site): string
    {
        abort_unless($job->guest_owner_id !== null && $job->guest_verified_at !== null && $offer->version > 0
            && $offer->request_id === $job->id && $offer->authority_id === $site->owner_id
            && $offer->company_id === $site->id, 404);
        $scope = ['request_id' => $job->id, 'company_id' => $site->id, 'company_owner_id' => $site->owner_id];
        $existing = DB::table('guest_publication_threads')->where($scope)->first();
        if ($existing) {
            return $existing->public_id;
        }
        abort_unless(GuestSettings::get()['contact'] && in_array($offer->state, [...RequestOffers::OPEN, 'chosen'], true)
            && ! in_array($job->state, ['cancelled', 'archived'], true), 409);
        $id = (string) Str::ulid();
        DB::table('guest_publication_threads')->insert($scope + [
            'public_id' => $id, 'guest_owner_id' => $job->guest_owner_id, 'state' => 'open',
            'opened_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    private static function side(Request $request, stdClass $thread): string
    {
        abort_unless($thread->opened_at !== null, 404);
        $user = $request->user();
        $user = $user instanceof User && $user->isAvailable() && $user->email_verified_at ? $user : null;
        $owner = GuestOwner::query()->findOrFail($thread->guest_owner_id);
        $kind = $thread->listing_id ? 'listing' : 'request';
        $scope = $kind.':'.($thread->listing_id ?? $thread->request_id);
        if ($thread->state !== 'pending' && (($owner->isAvailable() && $owner->email_verified_at && GuestAccess::permits($request, $owner, $scope))
            || ($user && $owner->claimed_user_id === $user->id))) {
            return 'publisher';
        }
        if ($thread->company_id && $user) {
            $site = DB::table('company_sites')->where(['id' => $thread->company_id, 'owner_id' => $thread->company_owner_id])
                ->where('state', 'published')->first();
            if ($site && CompanyAccess::permitted($site, $user, 'messages') && CompanyAccess::permitted($site, $user, 'job_offers')) {
                return 'peer';
            }
        }
        if ($thread->sender_guest_id !== null) {
            $sender = GuestOwner::query()->findOrFail($thread->sender_guest_id);
            if (($sender->isAvailable() && $sender->email_verified_at && GuestAccess::permits($request, $sender, 'thread:'.$thread->id))
                || ($user && $sender->claimed_user_id === $user->id)) {
                return 'peer';
            }
        }
        abort(404);
    }

    public function show(Request $request, string $thread): View
    {
        $row = DB::table('guest_publication_threads')->where('public_id', $thread)->firstOrFail();
        $side = self::side($request, $row);

        return view('guest.conversation', ['thread' => $row, 'side' => $side, 'messages' => self::messages($row->id)]);
    }

    public function reply(Request $request, string $thread): RedirectResponse
    {
        $data = $request->validate(['key' => ['required', 'uuid'], 'body' => ['required', 'string', 'min:2', 'max:1500']]);
        DB::transaction(static function () use ($request, $thread, $data): void {
            $query = DB::table('guest_publication_threads')->where('public_id', $thread);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $side = self::side($request, $row);
            abort_unless($row->state === 'open' || ($row->state === 'pending' && $side === 'peer'), 409, 'Rozmowa jest zamknięta.');
            if ($row->state === 'pending') {
                abort_unless(GuestSettings::get()['contact'] && Listing::publicCatalog(unlisted: true)->whereKey($row->listing_id)->exists(), 409);
            }
            $messages = DB::table('guest_publication_messages')->where('thread_id', $row->id);
            $prior = (clone $messages)->where(['send_key' => $data['key'], 'side' => $side])->value('body_cipher');
            if ($prior !== null) {
                abort_unless(hash_equals(Crypt::decryptString($prior), $data['body']), 409);

                return;
            }
            if ($row->request_id) {
                abort_if(DB::table('service_requests')->where('id', $row->request_id)->whereIn('state', ['cancelled', 'archived'])->exists(), 409);
            }
            abort_if((clone $messages)->count() >= 80, 409);
            abort_unless(RateLimiter::attempt('guest-thread:'.$row->id.':'.$side, 8, static fn () => true, 60), 429);
            $messages->insert(['thread_id' => $row->id, 'side' => $side, 'send_key' => $data['key'],
                'body_cipher' => Crypt::encryptString($data['body']), 'created_at' => now()]);
            $query->update(['state' => 'open', 'pending_cipher' => null, 'updated_at' => now()]);
            self::notify($row, $side);
        }, 3);

        return to_route('guest.conversation.show', $thread);
    }

    public function report(Request $request, string $thread): RedirectResponse
    {
        DB::transaction(static function () use ($request, $thread): void {
            $query = DB::table('guest_publication_threads')->where('public_id', $thread);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $side = self::side($request, $row);
            abort_unless($row->state === 'open', 409);
            $query->update(['state' => 'blocked', 'reported_at' => now(), 'reported_by' => $side, 'reviewed_at' => null, 'updated_at' => now()]);
        }, 3);

        return to_route('guest.conversation.show', $thread)->with('notice', 'Rozmowa została zablokowana i przekazana do moderacji.');
    }

    public static function messages(int $thread): Collection
    {
        return DB::table('guest_publication_messages')->where('thread_id', $thread)->orderBy('id')->limit(80)->get();
    }

    private static function notify(stdClass $thread, string $author): void
    {
        $key = 'guest-thread-notice:'.$thread->id.':'.$author;
        if (! RateLimiter::attempt($key, 1, static fn () => true, 300)) {
            return;
        }
        if ($author === 'publisher' && $thread->company_id) {
            $site = DB::table('company_sites')->where(['id' => $thread->company_id, 'owner_id' => $thread->company_owner_id, 'state' => 'published'])->first();
            $address = $site ? User::query()->whereKey($site->owner_id)->where('status', 'active')->whereNotNull('email_verified_at')->value('email') : null;
        } else {
            $recipient = GuestOwner::query()->find($author === 'publisher' ? $thread->sender_guest_id : $thread->guest_owner_id);
            $address = $recipient?->email_verified_at ? $recipient->email_cipher : null;
        }
        if ($address !== null) {
            $url = $author === 'publisher' && $thread->company_id
                ? route('guest.conversation.show', $thread->public_id) : route('guest.index');
            AccountTokens::notify($address, 'Nowa wiadomość w portalu', 'Treść znajdziesz po bezpiecznym zalogowaniu lub otwarciu linku do swoich publikacji.', $url);
        }
    }
}
