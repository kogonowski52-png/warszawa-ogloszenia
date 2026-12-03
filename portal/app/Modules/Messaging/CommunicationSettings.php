<?php

namespace App\Modules\Messaging;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CommunicationSettings
{
    public const VALUES = [
        'thread_seconds' => [7, 5, 60, 'Odświeżanie rozmowy (s)'],
        'inbox_seconds' => [45, 25, 180, 'Odświeżanie skrzynki (s)'],
        'header_seconds' => [60, 30, 240, 'Odświeżanie licznika w nagłówku (s)'],
        'backoff_seconds' => [180, 60, 600, 'Maksymalna przerwa po błędzie (s)'],
        'starts_per_hour' => [12, 1, 60, 'Nowe rozmowy na godzinę'],
        'messages_per_minute' => [20, 2, 60, 'Wiadomości na minutę'],
        'repeat_recipients' => [3, 2, 20, 'Limit powtarzalnej wiadomości do różnych odbiorców w godzinie'],
        'image_kib' => [1536, 128, 4096, 'Rozmiar pliku JPG, PNG lub WebP (KiB)'],
        'files_per_message' => [4, 1, 8, 'Załączniki w jednej wiadomości'],
        'storage_mib' => [64, 4, 512, 'Prywatne miejsce na załączniki na konto (MiB)'],
        'thread_days' => [365, 30, 730, 'Retencja nieaktywnych rozmów (dni)'],
        'notice_days' => [180, 14, 365, 'Retencja powiadomień (dni)'],
        'report_days' => [90, 14, 365, 'Retencja rozstrzygniętego zgłoszenia i dowodu (dni)'],
        'mail_grace_minutes' => [3, 1, 30, 'Czas na odczyt czatu przed wysłaniem e-maila (min)'],
    ];

    public static function get(string $key): int
    {
        return self::all()[$key];
    }

    /** @return array<string,int> */
    public static function all(): array
    {
        return Cache::remember('communications.settings', 30, static function (): array {
            $stored = json_decode((string) DB::table('communication_settings')->where('id', 1)->value('settings'), true) ?? [];
            $settings = [];
            foreach (self::VALUES as $key => [$default, $min, $max]) {
                $value = $stored[$key] ?? $default;
                $settings[$key] = is_int($value) && $value >= $min && $value <= $max ? $value : $default;
            }

            return $settings;
        });
    }
}
