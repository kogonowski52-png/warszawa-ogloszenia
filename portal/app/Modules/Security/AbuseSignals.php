<?php

namespace App\Modules\Security;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AbuseSignals
{
    /** @var array<string, array{string, int, string}> */
    public const RULES = [
        'register-volume' => ['Dużo prób rejestracji w ciągu godziny', 12, 'review'],
        'register-pending' => ['Wiele nowych kont oczekujących na potwierdzenie', 6, 'review'],
        'register-duplicate' => ['Powtarzane próby użycia tego samego adresu', 5, 'review'],
        'register-throttle' => ['Powtarzane próby mimo ograniczenia formularza', 4, 'elevated'],
        'register-trap' => ['Powtarzane wypełnienie pola antyspamowego', 3, 'elevated'],
        'verification-failure' => ['Powtarzane nieudane próby potwierdzenia', 6, 'elevated'],
        'support-trap' => ['Powtarzane nadużycie formularza pomocy', 3, 'review'],
        'guest-trap' => ['Powtarzane nadużycie formularza publikacji gościa', 3, 'review'],
        'guest-volume' => ['Wiele prób publikacji bez konta', 18, 'review'],
    ];

    public static function key(string $scope, string $value): string
    {
        return hash_hmac('sha256', $scope.'|'.$value, (string) config('app.key'));
    }

    /**
     * Aggregate a single signal. A threshold starts a review and has no account side effect.
     * The same mechanism can accept signals from other validated public forms.
     */
    public function observe(string $signal, string $subject, ?int $user = null): void
    {
        [, $threshold, $risk] = self::RULES[$signal];
        $window = now()->startOfHour();
        $bucket = self::key($signal, $subject);
        DB::transaction(static function () use ($signal, $user, $threshold, $risk, $window, $bucket): void {
            DB::statement('INSERT INTO abuse_windows (signal_kind,bucket,window_started_at,hits) VALUES (?,?,?,1)
                ON DUPLICATE KEY UPDATE hits=hits+1', [$signal, $bucket, $window]);
            $hits = (int) DB::table('abuse_windows')->where(['signal_kind' => $signal, 'bucket' => $bucket, 'window_started_at' => $window])->value('hits');
            if ($hits < $threshold) {
                return;
            }
            $group = self::key('registration-case', $signal.'|'.$window->timestamp.'|'.$bucket);
            DB::table('registration_cases')->upsert([[
                'public_id' => (string) Str::ulid(), 'subject_id' => $user, 'signal_kind' => $signal, 'risk' => $risk,
                'state' => 'open', 'group_key' => $group, 'hits' => $hits, 'created_at' => now(), 'updated_at' => now(),
            ]], ['group_key'], ['hits']);
        }, 3);
    }

    public static function onHold(int $userId): bool
    {
        return DB::table('registration_cases')->where(['subject_id' => $userId, 'state' => 'held'])
            ->where('hold_until', '>', now())->exists();
    }

    public function prune(): void
    {
        DB::table('abuse_windows')->where('window_started_at', '<', now()->subDay())->orderBy('window_started_at')->limit(200)->delete();
        DB::table('registration_cases')->whereNotNull('group_key')->where('created_at', '<', now()->subDay())
            ->orderBy('id')->limit(100)->update(['group_key' => null]);
        DB::table('registration_cases')->where('updated_at', '<', now()->subDays(90))
            ->orderBy('updated_at')->limit(100)->delete();
    }
}
