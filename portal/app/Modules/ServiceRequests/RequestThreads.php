<?php

namespace App\Modules\ServiceRequests;

use App\Modules\GuestPublications\GuestConversations;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Messaging\Conversations;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class RequestThreads
{
    public function __construct(private Conversations $conversations, private RequestOffers $offers) {}

    public function open(stdClass $job, stdClass $offer, stdClass $site, User|GuestOwner $actor): string
    {
        abort_unless($offer->version > 0 && $site->id === $offer->company_id && $site->owner_id === $offer->authority_id, 404);
        if ($job->guest_owner_id !== null) {
            $id = app(GuestConversations::class)->job($job, $offer, $site);
            if (in_array($offer->state, RequestOffers::OPEN, true) && $offer->state !== 'negotiating') {
                $this->offers->mark($job, $offer, $actor, 'negotiating');
            }

            return $id;
        }
        if ($job->guest_origin_id !== null) {
            $carried = DB::table('guest_publication_threads')->where([
                'request_id' => $job->id, 'company_id' => $site->id, 'company_owner_id' => $site->owner_id,
                'guest_owner_id' => $job->guest_origin_id,
            ])->value('public_id');
            if ($carried !== null) {
                return $carried;
            }
        }
        abort_unless($actor instanceof User && $job->owner_id !== null, 404);
        $customer = $job->owner_id;
        $this->conversations->lockPair($customer, $site->owner_id);
        $this->conversations->assertUnblocked($customer, $site->owner_id);
        $scope = ['company_site_id' => $site->id, 'owner_id' => $site->owner_id, 'initiator_id' => $customer, 'service_request_id' => $job->id];
        $found = DB::table('message_threads')->where($scope)->first();
        if ($found) {
            abort_if($found->retiring_at !== null, 409);

            return $found->public_id;
        }
        abort_unless(in_array($offer->state, [...RequestOffers::OPEN, 'chosen'], true)
            && ! in_array($job->state, ['cancelled', 'archived'], true), 409);
        $starter = $actor->id === $customer ? $customer : $site->owner_id;
        $this->conversations->assertStartLimit($starter);
        $now = now();
        $publicId = (string) Str::ulid();
        $threadId = DB::table('message_threads')->insertGetId($scope + ['public_id' => $publicId, 'request_offer_id' => $offer->id,
            'company_state' => 'new', 'listing_title' => $job->title, 'activity_at' => $now, 'created_at' => $now]);
        DB::table('message_members')->insert([
            ['thread_id' => $threadId, 'user_id' => $customer, 'activity_at' => $now],
            ['thread_id' => $threadId, 'user_id' => $site->owner_id, 'activity_at' => $now],
        ]);
        if (in_array($offer->state, RequestOffers::OPEN, true)) {
            $this->offers->mark($job, $offer, $actor, 'negotiating');
        }

        return $publicId;
    }

    public static function guestThread(string $thread): bool
    {
        return DB::table('guest_publication_threads')->where('public_id', $thread)->exists();
    }
}
