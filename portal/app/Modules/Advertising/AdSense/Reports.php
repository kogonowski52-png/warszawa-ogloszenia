<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Advertising\Ads;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class Reports
{
    private const HEADERS = ['DATE', 'IMPRESSIONS', 'CLICKS', 'ESTIMATED_EARNINGS'];

    public static function apiConfigured(): bool
    {
        foreach (['client_id', 'client_secret', 'refresh_token'] as $name) {
            if (! is_string(config('adsense.oauth.'.$name)) || config('adsense.oauth.'.$name) === '') {
                return false;
            }
        }

        return true;
    }

    /** @param array{from:string,until:string} $range */
    public function fromApi(string $publisher, string $currency, array $range): int
    {
        if (! self::apiConfigured()) {
            Ads::fail('Uzupełnij prywatną konfigurację OAuth raportów.', 'report');
        }
        try {
            $grant = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(7)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'refresh_token',
                'client_id' => config('adsense.oauth.client_id'),
                'client_secret' => config('adsense.oauth.client_secret'),
                'refresh_token' => config('adsense.oauth.refresh_token'),
            ]);
            $token = $grant->json('access_token');
            if (! $grant->successful() || ! is_string($token) || $token === '') {
                Ads::fail('Google odrzuciło uwierzytelnienie raportu. Sprawdź konto i zakres adsense.readonly.', 'report');
            }
            $params = ['currencyCode' => $currency, 'dimensions' => 'DATE', 'languageCode' => 'en-US', 'limit' => 367,
                'reportingTimeZone' => 'ACCOUNT_TIME_ZONE'];
            foreach (['from' => 'startDate', 'until' => 'endDate'] as $key => $name) {
                [$year, $month, $day] = explode('-', $range[$key]);
                $params += [$name.'.year' => (int) $year, $name.'.month' => (int) $month, $name.'.day' => (int) $day];
            }
            $metrics = '&metrics=IMPRESSIONS&metrics=CLICKS&metrics=ESTIMATED_EARNINGS';
            $url = 'https://adsense.googleapis.com/v2/accounts/'.$publisher.'/reports:generate?'.http_build_query($params).$metrics;
            $result = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(12)->get($url);
            $payload = $result->json();
        } catch (ConnectionException) {
            Ads::fail('Nie udało się połączyć z usługą raportowania Google.', 'report');
        }
        if (! $result->successful() || ! is_array($payload) || array_column($payload['headers'] ?? [], 'name') !== self::HEADERS
            || (int) ($payload['totalMatchedRows'] ?? 0) > 366) {
            Ads::fail('Odpowiedź raportu AdSense jest niekompletna albo niedostępna.', 'report');
        }
        $reportedCurrency = $payload['headers'][3]['currencyCode'] ?? $currency;
        if ($reportedCurrency !== $currency) {
            Ads::fail('Waluta odpowiedzi AdSense różni się od wybranej.', 'report');
        }
        $records = array_map(fn (array $row): array => array_column($row['cells'] ?? [], 'value'), $payload['rows'] ?? []);

        return $this->persist($publisher, $currency, 'api', $records, $range);
    }

    /** @param array{from:string,until:string} $range */
    public function fromCsv(string $publisher, string $currency, UploadedFile $csv, array $range): int
    {
        $file = fopen($csv->getPathname(), 'rb');
        if ($file === false) {
            Ads::fail('Nie można odczytać pliku CSV.', 'report');
        }
        try {
            $headers = fgetcsv($file, 8192, escape: '');
            if (is_array($headers) && is_string($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }
            if ($headers !== self::HEADERS) {
                Ads::fail('Wymagany nagłówek CSV: '.implode(',', self::HEADERS).'.', 'report');
            }
            $records = [];
            while (($row = fgetcsv($file, 8192, escape: '')) !== false) {
                if ($row !== [null]) {
                    $records[] = $row;
                }
                if (count($records) > 366) {
                    Ads::fail('Import obejmuje maksymalnie 366 wierszy danych.', 'report');
                }
            }
        } finally {
            fclose($file);
        }

        return $this->persist($publisher, $currency, 'csv', $records, $range);
    }

    /** @param list<array<mixed>> $records
     * @param  array{from:string,until:string}  $range
     */
    private function persist(string $publisher, string $currency, string $source, array $records, array $range): int
    {
        $items = [];
        foreach ($records as $record) {
            [$day, $views, $clicks, $earnings] = array_pad($record, 4, null);
            if (count($record) !== 4 || ! is_string($day) || ! preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $day, $parts)
                || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
                || $day < $range['from'] || $day > $range['until'] || isset($items[$day])
                || ! is_scalar($views) || ! preg_match('/\A\d{1,15}\z/', (string) $views)
                || ! is_scalar($clicks) || ! preg_match('/\A\d{1,15}\z/', (string) $clicks)
                || ! is_scalar($earnings) || ! preg_match('/\A(-?)(\d{1,11})(?:\.(\d{1,6}))?\z/', (string) $earnings, $amount)) {
                Ads::fail('Raport zawiera nieprawidłowy lub powtórzony wiersz dzienny.', 'report');
            }
            $micros = ((int) $amount[2] * 1_000_000 + (int) str_pad($amount[3] ?? '', 6, '0')) * ($amount[1] === '-' ? -1 : 1);
            $items[$day] = ['publisher' => $publisher, 'day' => $day, 'currency' => $currency, 'impressions' => (int) $views,
                'clicks' => (int) $clicks, 'earnings_micros' => $micros, 'source' => $source, 'imported_at' => now()];
        }
        if ($items !== []) {
            DB::table('adsense_daily')->upsert(array_values($items), ['publisher', 'day', 'currency'],
                ['impressions', 'clicks', 'earnings_micros', 'source', 'imported_at']);
        }

        return count($items);
    }
}
