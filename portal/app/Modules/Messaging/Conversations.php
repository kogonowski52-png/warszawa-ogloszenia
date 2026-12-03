<?php

namespace App\Modules\Messaging;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Listings\Listing;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class Conversations
{
    public function __construct(private Notify $notify) {}

    public function find(string $publicId, User $actor): stdClass
    {
        $record = DB::table('message_threads as t')->join('message_members as m', 'm.thread_id', '=', 't.id')
            ->where('m.user_id', $actor->id)->where('t.public_id', $publicId)->whereNull('t.retiring_at')
            ->where(static fn ($q) => $q->whereNull('t.company_site_id')->orWhere('t.initiator_id', $actor->id))
            ->where(static fn ($q) => $q->where('t.last_position', '>', 0)->orWhere('t.initiator_id', $actor->id))
            ->first(['t.*', 'm.muted', 'm.important', 'm.archived_at', 'm.manual_unread', 'm.read_position', 'm.unread_count']);
        abort_unless($record !== null, 404);

        return $record;
    }

    public function offer(string $publicId, User $actor): Listing
    {
        $listing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail();
        abort_if($listing->owner_id === $actor->id, 403, 'To Twoje ogłoszenie.');

        return $listing;
    }

    public function existing(Listing $listing, User $actor): ?string
    {
        $thread = DB::table('message_threads')->where(['listing_id' => $listing->id, 'owner_id' => $listing->owner_id, 'initiator_id' => $actor->id])->first(['public_id', 'retiring_at']);
        abort_if($thread?->retiring_at, 409, 'Poczekaj na zakończenie porządkowania starszej rozmowy.');

        return $thread?->public_id;
    }

    public function start(Listing $listing, User $actor): string
    {
        return DB::transaction(function () use ($listing, $actor): string {
            $this->lockPair($actor->id, $listing->owner_id);
            $offer = Listing::publicCatalog(unlisted: true)->withoutEagerLoads()->whereKey($listing->id)->lockForUpdate()->firstOrFail();
            abort_unless($offer->owner_id === $listing->owner_id, 409);
            if ($existing = $this->existing($offer, $actor)) {
                return $existing;
            }
            $this->assertUnblocked($actor->id, $offer->owner_id);
            $this->assertStartLimit($actor->id);
            $id = (string) Str::ulid();
            $time = now();
            $thread = DB::table('message_threads')->insertGetId(['public_id' => $id, 'listing_id' => $offer->id,
                'initiator_id' => $actor->id, 'owner_id' => $offer->owner_id, 'company_id' => $offer->company_id,
                'listing_title' => $offer->title, 'created_at' => $time, 'activity_at' => $time]);
            DB::table('message_members')->insert([
                ['thread_id' => $thread, 'user_id' => $actor->id, 'activity_at' => $time],
                ['thread_id' => $thread, 'user_id' => $offer->owner_id, 'activity_at' => $time],
            ]);

            return $id;
        }, 3);
    }

    /** @param list<string> $files */
    public function send(stdClass $known, User $actor, string $key, string $text, ?int $reply, array $files, ?User $operator = null): int
    {
        $text = trim($text);
        sort($files, SORT_STRING);
        $payload = [$text, $reply, $files];
        if ($operator !== null) {
            $payload[] = $operator->id;
        }
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($known, $actor, $key, $text, $reply, $files, $hash, $operator): int {
            $site = null;
            if ($known->company_site_id !== null) {
                $site = DB::table('company_sites')->where('id', $known->company_site_id)->lockForUpdate()->first();
                abort_unless($site && $site->owner_id === $known->owner_id, 409, 'Rozmowa została zamknięta.');
                if ($operator !== null) {
                    abort_unless($actor->id === $site->owner_id && CompanyAccess::permitted($site, $operator, 'messages'), 404);
                } else {
                    abort_unless($actor->id === $known->initiator_id, 404);
                }
            } else {
                abort_if($operator !== null, 404);
            }
            $peer = self::peer($known, $actor->id);
            $this->lockPair($actor->id, $peer);
            $thread = $this->lockThread($known->id);
            $existing = DB::table('messages')->where(['thread_id' => $thread->id, 'sender_id' => $actor->id, 'client_key' => $key])->first(['position', 'request_hash']);
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Ta próba wysyłki dotyczy innej treści.');

                return (int) $existing->position;
            }
            abort_if($thread->company_state === 'closed', 409, 'Rozmowa została zamknięta.');
            $this->assertUnblocked($actor->id, $peer);
            if ($text === '' && $files === []) {
                throw ValidationException::withMessages(['body' => 'Wpisz wiadomość lub dodaj zdjęcie.']);
            }
            if ($reply !== null && ! DB::table('messages')->where(['thread_id' => $thread->id, 'position' => $reply])->exists()) {
                throw ValidationException::withMessages(['reply' => 'Wybierz wiadomość z tej rozmowy.']);
            }
            $uploads = DB::table('message_attachments')->where(['thread_id' => $thread->id, 'user_id' => $actor->id])->whereNull('message_id')
                ->where('created_at', '>=', now()->subDay())->whereIn('public_id', $files)->lockForUpdate()->pluck('public_id');
            if ($uploads->count() !== count($files)) {
                throw ValidationException::withMessages(['attachments' => 'Dodaj ponownie wygasłe lub niedostępne zdjęcia.']);
            }
            $bodyHash = $this->enforceMessageLimits($actor, $thread, $text);
            $position = $thread->last_position + 1;
            $time = now();
            $message = DB::table('messages')->insertGetId(['thread_id' => $thread->id, 'sender_id' => $actor->id, 'position' => $position,
                'client_key' => $key, 'request_hash' => $hash, 'body_hash' => $bodyHash, 'body' => $text, 'reply_position' => $reply,
                'flagged' => MessageRisk::warning($text), 'created_at' => $time, 'operator_id' => $operator?->id]);
            DB::table('message_attachments')->whereIn('public_id', $uploads)->update(['message_id' => $message]);
            $changes = ['last_position' => $position, 'activity_at' => $time];
            if ($site && $operator) {
                $changes['company_state'] = 'answered';
            }
            if ($thread->first_reply_seconds === null && $thread->last_position > 0 && $actor->id === $thread->owner_id) {
                $first = DB::table('messages')->where(['thread_id' => $thread->id, 'position' => 1])->value('created_at');
                $changes['first_reply_seconds'] = max(0, $time->timestamp - strtotime($first));
            }
            DB::table('message_threads')->where('id', $thread->id)->update($changes);
            $members = DB::table('message_members')->where('thread_id', $thread->id);
            $recipient = (clone $members)->where('user_id', $peer);
            $muted = (bool) (clone $recipient)->value('muted');
            $recipient->increment('unread_count', 1, ['activity_at' => $time, 'archived_at' => null]);
            $members->where('user_id', $actor->id)->update(['activity_at' => $time, 'archived_at' => null]);
            if (! $muted) {
                if ($site && $operator === null) {
                    $this->notify->record($peer, NotificationType::CompanyInquiry, "company-message:{$thread->id}:$position", $site->public_id, position: $position);
                } else {
                    $this->notify->record($peer, NotificationType::Message, "message:{$thread->id}:$position", $thread->public_id, position: $position);
                }
            }

            return $position;
        }, 3);
    }

    public function seen(stdClass $known, User $actor, int $position): void
    {
        if ($position <= $known->read_position && ! $known->manual_unread) {
            return;
        }
        DB::transaction(function () use ($known, $actor, $position): void {
            $thread = $this->lockThread($known->id);
            $members = DB::table('message_members')->where(['thread_id' => $thread->id, 'user_id' => $actor->id]);
            $member = (clone $members)->first();
            abort_unless($member !== null, 404);
            $through = max($member->read_position, min($position, $thread->last_position));
            $unread = DB::table('messages')->where('thread_id', $thread->id)->where('sender_id', self::peer($thread, $actor->id))
                ->where('position', '>', $through)->count();
            $members->update(['read_position' => $through, 'unread_count' => $unread, 'manual_unread' => false]);
            $this->notify->readThrough($actor->id, $thread->public_id, $through);
            if ($thread->company_site_id !== null && $thread->owner_id === $actor->id) {
                DB::table('notifications')->where(['user_id' => $actor->id, 'type' => NotificationType::CompanyInquiry->value])
                    ->where('event_key', 'like', "company-message:{$thread->id}:%")->where('event_position', '<=', $through)
                    ->whereNull('read_at')->update(['read_at' => now(), 'mail_due_at' => null]);
            }
        }, 3);
    }

    public function change(stdClass $known, User $actor, string $action): void
    {
        if (in_array($action, ['block', 'unblock'], true)) {
            $peer = self::peer($known, $actor->id);
            DB::transaction(function () use ($actor, $peer, $action): void {
                $this->lockPair($actor->id, $peer, requirePeer: false);
                $keys = ['user_id' => $actor->id, 'peer_id' => $peer];
                if ($action === 'block') {
                    DB::table('message_blocks')->insertOrIgnore($keys + ['created_at' => now()]);
                } else {
                    DB::table('message_blocks')->where($keys)->delete();
                }
            }, 3);

            return;
        }
        $changes = match ($action) {
            'archive' => ['archived_at' => now()], 'restore' => ['archived_at' => null],
            'mute' => ['muted' => true], 'unmute' => ['muted' => false],
            'important' => ['important' => true], 'unimportant' => ['important' => false],
            'unread' => ['manual_unread' => true],
            default => throw new \InvalidArgumentException('Unsupported conversation action'),
        };
        DB::table('message_members')->where(['thread_id' => $known->id, 'user_id' => $actor->id])->update($changes);
        if ($action === 'mute') {
            DB::table('notifications')->where(['user_id' => $actor->id, 'type' => NotificationType::Message->value, 'reference' => $known->public_id])
                ->whereNull('delivery_id')->update(['mail_due_at' => null]);
        }
    }

    public function unblock(User $actor, string $peer): void
    {
        $id = DB::table('users')->where('public_id', $peer)->value('id');
        abort_unless($id, 404);
        DB::transaction(function () use ($actor, $id): void {
            $this->lockPair($actor->id, $id, requirePeer: false);
            DB::table('message_blocks')->where(['user_id' => $actor->id, 'peer_id' => $id])->delete();
        }, 3);
    }

    public function assertStartLimit(int $actor): void
    {
        $limit = CommunicationSettings::get('starts_per_hour');
        $recent = DB::table('message_threads')->where('initiator_id', $actor)->where('created_at', '>=', now()->subHour())->limit($limit)->pluck('id');
        abort_if($recent->count() >= $limit, 429, 'Przekroczono limit nowych rozmów. Spróbuj później.');
    }

    public function lockPair(int $actor, int $other, bool $requirePeer = true): void
    {
        abort_if($actor === $other, 403);
        $locked = DB::table('users')->whereIn('id', [$actor, $other])->orderBy('id')->lockForUpdate()->get(['id', 'status', 'email_verified_at'])->keyBy('id');
        $self = $locked->get($actor);
        $peer = $locked->get($other);
        abort_unless($self?->status === 'active' && $self->email_verified_at && $peer, 403);
        abort_if($requirePeer && ($peer->status !== 'active' || ! $peer->email_verified_at), 409, 'Wysyłanie w tej rozmowie jest niedostępne.');
    }

    public function lockThread(int $id): stdClass
    {
        $thread = DB::table('message_threads')->where('id', $id)->lockForUpdate()->first();
        abort_unless($thread && $thread->retiring_at === null, 404);

        return $thread;
    }

    public function assertUnblocked(int $actor, int $peer): void
    {
        abort_if($this->blocks($actor, $peer)->exists(), 409, 'Wysyłanie w tej rozmowie jest niedostępne.');
    }

    public function blocks(int $actor, int $peer): Builder
    {
        return DB::table('message_blocks')->where(['user_id' => $actor, 'peer_id' => $peer])->orWhere(['user_id' => $peer, 'peer_id' => $actor]);
    }

    public static function peer(stdClass $thread, int $actor): int
    {
        return $thread->owner_id === $actor ? $thread->initiator_id : $thread->owner_id;
    }

    private function enforceMessageLimits(User $actor, stdClass $thread, string $text): ?string
    {
        $limit = CommunicationSettings::get('messages_per_minute');
        $recent = DB::table('messages')->where('sender_id', $actor->id)->where('created_at', '>=', now()->subMinute())->limit($limit)->pluck('id');
        abort_if($recent->count() >= $limit, 429, 'Wysyłasz zbyt wiele wiadomości w krótkim czasie.');
        $folded = Str::squish(Str::lower($text));
        if (mb_strlen($folded) < 12) {
            return null;
        }
        $hash = hash('sha256', $folded);
        $peer = self::peer($thread, $actor->id);
        $peers = DB::table('messages as m')->join('message_threads as t', 't.id', '=', 'm.thread_id')
            ->where('m.sender_id', $actor->id)->where('m.body_hash', $hash)->where('m.created_at', '>=', now()->subHour())
            ->selectRaw('DISTINCT IF(t.owner_id = ?,t.initiator_id,t.owner_id) AS recipient', [$actor->id])->pluck('recipient');
        abort_if(! $peers->contains($peer) && $peers->count() >= CommunicationSettings::get('repeat_recipients'), 429,
            'Wstrzymano powtarzającą się wysyłkę do wielu osób.');

        return $hash;
    }
}
