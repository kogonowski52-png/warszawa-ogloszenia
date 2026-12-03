<?php

namespace App\Modules\Notifications;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PortalAnnouncements
{
    public function __construct(private Notify $notify) {}

    public function audience(string $group, ?int $target): Builder
    {
        $query = DB::table('users')->where('status', 'active')->whereNotNull('email_verified_at');
        if ($group === 'user') {
            $query->where('id', $target);
        } elseif (in_array($group, ['company', 'private'], true)) {
            $query->where('account_type', $group);
        }

        return $query;
    }

    public function tick(int|float $deadline): void
    {
        $items = DB::table('portal_announcements')->where('state', 'active')->orderBy('id')->limit(3)->pluck('id');
        foreach ($items as $item) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(function () use ($item): void {
                $row = DB::table('portal_announcements')->where(['id' => $item, 'state' => 'active'])->lockForUpdate()->first();
                if (! $row) {
                    return;
                }
                $people = $this->audience($row->audience, $row->target_id)->where('id', '>', $row->last_user_id)
                    ->where('id', '<=', $row->audience_ceiling)->orderBy('id')->limit(24)->pluck('id');
                foreach ($people as $person) {
                    $type = $row->kind === 'security' ? NotificationType::SecurityAnnouncement : NotificationType::Announcement;
                    $this->notify->record($person, $type, 'announcement:'.$row->public_id, $row->public_id, $row->title);
                }
                DB::table('portal_announcements')->where('id', $item)->update(['state' => $people->count() < 24 ? 'finished' : 'active',
                    'processed' => $row->processed + $people->count(), 'last_user_id' => $people->last() ?? $row->last_user_id]);
            }, 3);
        }
    }

    public function get(string $publicId, bool $lock = false): stdClass
    {
        $query = DB::table('portal_announcements')->where('public_id', $publicId);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($row !== null, 404);

        return $row;
    }
}
