<?php

namespace App\Modules\Notifications;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class NotificationPreferences
{
    public const TOPICS = [
        'messages' => 'Wiadomości prywatne', 'listings' => 'Moje ogłoszenia', 'favorites' => 'Obserwowane oferty',
        'searches' => 'Zapisane wyszukiwania', 'portal' => 'Komunikaty portalu', 'marketing' => 'Informacje handlowe',
        'newsletter' => 'Newsletter', 'business' => 'Firmy i opinie', 'jobs' => 'Giełda zleceń', 'advertising' => 'Przyszłe komunikaty reklamowe',
    ];

    public const FREQUENCIES = ['instant' => 'Na bieżąco', 'daily' => 'Podsumowanie dzienne',
        'weekly' => 'Podsumowanie tygodniowe', 'off' => 'Wyłączone'];

    /** @return array<string,array{in_app:bool,email:string}> */
    public function forUser(int $id): array
    {
        $profile = DB::table('user_profiles')->where('user_id', $id)->first(['email_messages', 'email_activity']);
        $saved = DB::table('notification_preferences')->where('user_id', $id)->get()->keyBy('topic');
        $settings = [];
        foreach (array_keys(self::TOPICS) as $topic) {
            $default = match ($topic) {
                'messages' => ($profile->email_messages ?? true) ? 'daily' : 'off',
                'listings' => ($profile->email_activity ?? true) ? 'instant' : 'off',
                'searches' => 'daily',
                default => 'off',
            };
            $item = $saved->get($topic);
            $settings[$topic] = ['in_app' => $item ? (bool) $item->in_app : ! in_array($topic, ['marketing', 'newsletter'], true),
                'email' => $item->email ?? $default];
        }
        $settings['security'] = ['in_app' => true, 'email' => 'instant'];

        $settings['finance'] = ['in_app' => true, 'email' => 'instant'];

        return $settings;
    }

    /** @param array<string,array{in_app?:mixed,email:string}> $values */
    public function save(User $account, array $values): void
    {
        DB::transaction(function () use ($account, $values): void {
            foreach ($values as $topic => $value) {
                DB::table('notification_preferences')->updateOrInsert(['user_id' => $account->id, 'topic' => $topic],
                    ['in_app' => ! empty($value['in_app']), 'email' => $value['email']]);
                if ($value['email'] === 'off') {
                    $types = array_values(array_map(static fn (NotificationType $type) => $type->value,
                        array_filter(NotificationType::cases(), static fn (NotificationType $type) => $type->topic() === $topic)));
                    DB::table('notifications')->where('user_id', $account->id)->whereIn('type', $types)
                        ->whereNull('delivery_id')->update(['mail_due_at' => null]);
                }
            }
        });
    }
}
