<?php

namespace App\Modules\Cms;

use RuntimeException;

final class CmsHttpsFeed implements CmsFeedFetcher
{
    public const MAX_BYTES = 262144;

    public function read(string $url, int $timeoutMilliseconds): string
    {
        $parts = self::endpoint($url);
        $host = strtolower($parts['host']);
        $answers = @dns_get_record($host, DNS_A | DNS_AAAA);
        $addresses = [];
        foreach ($answers ?: [] as $answer) {
            $address = $answer['ip'] ?? $answer['ipv6'] ?? null;
            if ($address !== null) {
                if (! self::globalAddress($address)) {
                    throw new RuntimeException('source_network_denied');
                }
                $addresses[] = $address;
            }
        }
        if ($addresses === []) {
            throw new RuntimeException('source_dns_unavailable');
        }
        $address = $addresses[0];
        $pinned = str_contains($address, ':') ? '['.$address.']' : $address;
        $buffer = '';
        $headerBytes = 0;
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('source_transport_unavailable');
        }
        try {
            curl_setopt_array($curl, [
                CURLOPT_PROTOCOLS_STR => 'HTTPS', CURLOPT_REDIR_PROTOCOLS_STR => 'HTTPS',
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXREDIRS => 0,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE => [$host.':443:'.$pinned], CURLOPT_PROXY => '',
                CURLOPT_CONNECTTIMEOUT_MS => min(1400, $timeoutMilliseconds),
                CURLOPT_TIMEOUT_MS => min(4000, $timeoutMilliseconds), CURLOPT_NOSIGNAL => true,
                CURLOPT_USERAGENT => 'MarketplacePremiumFeed/1.0',
                CURLOPT_HTTPHEADER => ['Accept: application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.8', 'Accept-Encoding: identity'],
                CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headerBytes): int {
                    $headerBytes += strlen($line);

                    return $headerBytes <= 16384 ? strlen($line) : 0;
                },
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$buffer): int {
                    if (strlen($buffer) + strlen($chunk) > self::MAX_BYTES) {
                        return 0;
                    }
                    $buffer .= $chunk;

                    return strlen($chunk);
                },
            ]);
            if (curl_exec($curl) === false
                || (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200
                || inet_pton((string) curl_getinfo($curl, CURLINFO_PRIMARY_IP)) !== inet_pton($address)) {
                throw new RuntimeException('source_request_failed');
            }

            return $buffer;
        } finally {
            unset($curl);
        }
    }

    /** @return array{host:string} */
    public static function endpoint(string $url): array
    {
        $parts = parse_url($url);
        if (Cms::url($url) === null || ! is_array($parts) || ! isset($parts['host']) || ($parts['port'] ?? 443) !== 443
            || ! preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/iD', $parts['host'])
            || preg_match('/\.(?:localhost|local|internal|test|invalid|example)\z/iD', $parts['host']) || isset($parts['fragment'])) {
            throw new RuntimeException('source_address_denied');
        }

        return ['host' => $parts['host']];
    }

    public static function globalAddress(string $address): bool
    {
        $binary = inet_pton($address);
        if ($binary === false || (strlen($binary) === 16 && (ord($binary[0]) === 0xFF
            || str_starts_with($binary, str_repeat("\0", 10)."\xff\xff")))) {
            return false;
        }
        if (strlen($binary) === 4 && ord($binary[0]) >= 224) {
            return false;
        }

        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }
}
