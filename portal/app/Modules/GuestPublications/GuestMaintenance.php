<?php

namespace App\Modules\GuestPublications;

use App\Modules\Listings\ListingMedia;
use App\Modules\ServiceRequests\RequestImages;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class GuestMaintenance
{
    public function __construct(private ListingMedia $media) {}

    public function tick(int|float $deadline): void
    {
        $settings = GuestSettings::get();
        $cutoff = now()->subHours((int) $settings['draft_hours']);
        foreach (['listings', 'service_requests'] as $table) {
            $query = DB::table($table)->where('guest_pending_at', '<', $cutoff);
            foreach ((clone $query)->orderBy('guest_pending_at')->orderBy('id')->limit(12)->pluck('id') as $id) {
                if (hrtime(true) >= $deadline) {
                    return;
                }
                $files = DB::transaction(static function () use ($query, $table, $id): array {
                    $current = (clone $query)->where('id', $id)->lockForUpdate()->first();
                    if ($current === null) {
                        return [];
                    }
                    $listings = $table === 'listings';
                    $images = $listings ? DB::table('listing_images')->where('listing_id', $id)
                        : DB::table('request_images')->where('request_id', $id);
                    $files = (clone $images)->pluck('file_key')->all();
                    if ($listings) {
                        DB::table($table)->where('id', $id)->update(['cover_image_id' => null]);
                        $images->delete();
                    }
                    DB::table($table)->where('id', $id)->delete();

                    return $files;
                }, 3);
                foreach ($files as $key) {
                    $table === 'listings' ? $this->media->removeFiles($key) : RequestImages::removeFiles($key);
                }
            }
        }
        if (hrtime(true) >= $deadline) {
            return;
        }
        $technical = now()->subDays((int) $settings['technical_days']);
        DB::table('guest_publication_tokens')->where('expires_at', '<', now()->subHour())->orderBy('expires_at')->limit(150)->delete();
        DB::table('guest_publication_audit')->where('created_at', '<', $technical)->where('action', '<>', 'claim.completed')
            ->orderBy('created_at')->limit(120)->delete();
        DB::table('guest_publication_threads')->where('state', 'pending')->where('updated_at', '<', $cutoff)->orderBy('updated_at')->limit(15)->delete();
        DB::table('guest_publication_threads')->whereIn('state', ['open', 'closed'])->where('updated_at', '<', now()->subDays(90))
            ->orderBy('updated_at')->limit(15)->delete();
        DB::table('guest_publication_threads')->where('state', 'blocked')->where('reviewed_at', '<', now()->subDays(90))
            ->orderBy('reviewed_at')->limit(15)->delete();
        $this->pruneUnusedOwners($technical, $deadline);
    }

    private function pruneUnusedOwners(CarbonInterface $cutoff, int|float $deadline): void
    {
        if (hrtime(true) >= $deadline) {
            return;
        }
        $query = DB::table('guest_publication_owners as g')->whereNull('g.email_verified_at')->where('g.updated_at', '<', $cutoff)
            ->whereNotExists(fn ($q) => $q->from('guest_publication_threads')->whereColumn('sender_guest_id', 'g.id'))
            ->whereNotExists(fn ($q) => $q->from('listings')->whereColumn('guest_owner_id', 'g.id'))
            ->whereNotExists(fn ($q) => $q->from('service_requests')->whereColumn('guest_owner_id', 'g.id'))
            ->whereNotExists(fn ($q) => $q->from('guest_publication_tokens')->whereColumn('guest_owner_id', 'g.id'))
            ->whereNotExists(fn ($q) => $q->from('guest_publication_audit')->whereColumn('guest_owner_id', 'g.id'));
        foreach ($query->orderBy('g.updated_at')->limit(10)->pluck('g.id') as $id) {
            DB::transaction(static function () use ($query, $id): void {
                if (GuestOwner::query()->lockForUpdate()->find($id) && (clone $query)->where('g.id', $id)->exists()) {
                    DB::table('guest_publication_owners')->where('id', $id)->delete();
                }
            }, 3);
        }
    }
}
