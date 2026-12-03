<?php

namespace App\Modules\Notifications;

use App\Modules\Messaging\CommunicationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Notify
{
    public function __construct(private NotificationPreferences $preferences) {}

    public function record(int $userId, NotificationType $type, string $key, ?string $reference = null, ?string $label = null, int $position = 0, bool $email = true, ?string $frequency = null, bool $inApp = true): void
    {
        $settings = $this->preferences->forUser($userId)[$type->topic()];
        $settings['in_app'] = $settings['in_app'] && $inApp;
        if ($frequency !== null && $settings['email'] !== 'off') {
            $settings['email'] = $frequency;
        }
        if (! $settings['in_app'] && (! $email || $settings['email'] === 'off')) {
            return;
        }
        $now = now();
        $due = ! $email ? null : match ($settings['email']) {
            'instant' => $type === NotificationType::Message ? $now->copy()->addMinutes(CommunicationSettings::get('mail_grace_minutes')) : $now,
            'daily' => $now->copy()->setTimezone(config('portal.display_timezone'))->addDay()->startOfDay()->addHours(8)->utc(),
            'weekly' => $now->copy()->setTimezone(config('portal.display_timezone'))->addWeek()->startOfWeek()->addHours(8)->utc(),
            default => null,
        };
        DB::table('notifications')->insertOrIgnore(['public_id' => (string) Str::ulid(), 'user_id' => $userId,
            'type' => $type->value, 'event_key' => $key, 'reference' => $reference, 'label' => $label ? mb_substr($label, 0, 180) : null,
            'event_position' => $position, 'in_app' => $settings['in_app'], 'mail_due_at' => $due, 'created_at' => $now]);
    }

    public function readThrough(int $userId, string $thread, int $position): void
    {
        DB::table('notifications')->where(['user_id' => $userId, 'type' => NotificationType::Message->value, 'reference' => $thread])
            ->whereNull('read_at')->where('event_position', '<=', $position)->update(['read_at' => now(), 'mail_due_at' => null]);
    }
}
