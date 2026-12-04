<?php

namespace App\Modules\Finance\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class ProviderHttp
{
    public static function request(int $seconds = 4): PendingRequest
    {
        return Http::connectTimeout(2)->timeout($seconds)->withoutRedirecting()->acceptJson();
    }

    public static function send(PendingRequest $http, string $method, string $url, array $data = [], int $limit = 524288): Response
    {
        try {
            $response = $http->send($method, $url, $data);
        } catch (ConnectionException) {
            throw new ProviderFailure('network');
        }
        if (strlen($response->body()) > $limit) {
            throw new ProviderFailure('response_size', false);
        }
        if ($response->status() === 429 || $response->serverError()) {
            throw new ProviderFailure('http_'.$response->status());
        }

        return $response;
    }

    public static function redirect(mixed $url, string $host): string
    {
        $parts = is_string($url) && strlen($url) <= 2048 && ! preg_match('/[\\\\\x00-\x20\x7f]/', $url)
            ? parse_url($url) : false;
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== $host
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new ProviderFailure('redirect', false);
        }

        return $url;
    }

    public static function entry(mixed $value): string
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/\A[A-Za-z0-9._:-]{1,80}\z/D', (string) $value)) {
            throw new ProviderFailure('identifier', false);
        }

        return (string) $value;
    }

    public static function amount(mixed $value): int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/\A[0-9]{1,9}\z/D', (string) $value)) {
            throw new ProviderFailure('amount', false);
        }

        return (int) $value;
    }

    public static function verifiedAmount(mixed $gross, mixed $currency, mixed $merchant, mixed $reference, \stdClass $payment): void
    {
        if (self::amount($gross) !== (int) $payment->gross || $currency !== $payment->currency
            || (string) $merchant !== $payment->merchant || $reference !== $payment->reference) {
            throw new ProviderFailure('transaction_mismatch', false);
        }
    }
}
