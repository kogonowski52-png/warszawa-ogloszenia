<?php

namespace App\Modules\Notifications;

use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Identity\AccountTokens;
use App\Modules\Listings\Listing;
use Illuminate\Support\Facades\DB;

final class ListingNotices
{
    public function __construct(private Notify $notify) {}

    public function changed(Listing $listing, int $event, string $previous, string $action): void
    {
        $type = match ($action) {
            'review.approve' => NotificationType::ListingApproved,
            'review.reject' => NotificationType::ListingRejected,
            'review.changes' => NotificationType::ListingChanges,
            'publish' => NotificationType::ListingPublished,
            'expiry.warning' => NotificationType::ListingExpiring,
            'expire' => NotificationType::ListingExpired,
            'renew' => NotificationType::ListingRenewed,
            default => null,
        };
        if ($type && $listing->owner_id !== null) {
            $this->notify->record($listing->owner_id, $type, 'listing:'.$event, $listing->public_id, $listing->working()['title'] ?? null);
        }
        if ($type && $listing->guest_owner_id !== null) {
            $owner = GuestOwner::query()->find($listing->guest_owner_id);
            if ($owner?->email_verified_at && $owner->isAvailable()) {
                AccountTokens::notify($owner->email_cipher, 'Status ogłoszenia',
                    'Status ogłoszenia: '.Listing::STATUSES[$listing->status].'.', route('guest.index'));
            }
        }
        if ($previous !== $listing->status && $listing->published_at !== null
            && in_array($listing->status, ['published', 'reserved', 'paused', 'completed', 'expired', 'archived', 'deleted'], true)) {
            DB::table('favorite_notice_batches')->insertOrIgnore(['event_id' => $event, 'listing_id' => $listing->id, 'created_at' => now()]);
        }
    }

    public function tick(int|float $deadline): void
    {
        $groups = DB::table('favorite_notice_batches')->orderBy('event_id')->limit(3)->pluck('event_id');
        foreach ($groups as $event) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(function () use ($event): void {
                $group = DB::table('favorite_notice_batches')->where('event_id', $event)->lockForUpdate()->first();
                if (! $group) {
                    return;
                }
                $offer = DB::table('listings')->where('id', $group->listing_id)->first(['title', 'public_id', 'owner_id']);
                $watchers = DB::table('listing_favorites as f')->join('users as u', 'u.id', '=', 'f.user_id')
                    ->where('f.listing_id', $group->listing_id)->where('f.user_id', '>', $group->last_user_id)->when($offer->owner_id !== null, fn ($query) => $query->where('f.user_id', '<>', $offer->owner_id))
                    ->where('f.created_at', '<=', $group->created_at)->where('u.status', 'active')->whereNotNull('u.email_verified_at')
                    ->orderBy('f.user_id')->limit(20)->pluck('f.user_id');
                foreach ($watchers as $id) {
                    $this->notify->record($id, NotificationType::Favorite, 'favorite:'.$event, $offer->public_id, $offer->title);
                }
                if ($watchers->count() < 20) {
                    DB::table('favorite_notice_batches')->where('event_id', $event)->delete();
                } else {
                    DB::table('favorite_notice_batches')->where('event_id', $event)->update(['last_user_id' => $watchers->last()]);
                }
            }, 3);
        }
    }
}
