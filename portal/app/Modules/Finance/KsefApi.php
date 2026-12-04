<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\ProviderHttp;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use phpseclib4\Crypt\PublicKeyLoader;
use phpseclib4\Crypt\RSA;
use phpseclib4\Crypt\RSA\PublicKey;
use Throwable;

final class KsefApi
{
    private readonly string $base;

    public readonly string $token;

    public function __construct(string $environment, string $mode)
    {
        if ($environment === 'production' && ($mode !== 'LIVE' || Finance::mode() !== 'LIVE'
            || config('finance.ksef.production_approved') !== true || ! app()->environment('production'))) {
            throw new ProviderFailure('ksef_production_locked', false);
        }
        if (($environment === 'test' && ! in_array($mode, ['SANDBOX', 'AUTOMATED_TEST'], true)) || Finance::mode() !== $mode) {
            throw new ProviderFailure('ksef_environment', false);
        }
        $this->base = $environment === 'production' ? 'https://api.ksef.mf.gov.pl/v2' : 'https://api-test.ksef.mf.gov.pl/v2';
        $this->token = (string) config('finance.ksef.'.$environment.'_token');
        if (strlen($this->token) < 12 || strlen($this->token) > 240) {
            throw new ProviderFailure('ksef_missing_credentials', false);
        }
    }

    public function json(string $method, string $path, ?string $bearer = null, array $data = []): array
    {
        $result = $this->request($method, $path, $bearer, $data)->json();

        return is_array($result) ? $result : throw new ProviderFailure('ksef_response', false);
    }

    public function request(string $method, string $path, ?string $bearer = null, array $data = []): Response
    {
        $http = ProviderHttp::request();
        if ($bearer !== null) {
            $http = $http->withToken($bearer);
        }
        if (str_ends_with($path, '/upo')) {
            $http = $http->accept('application/xml');
        }
        $response = ProviderHttp::send($http, $method, $this->base.$path, $data === [] ? [] : ['json' => $data]);
        if (! $response->successful()) {
            throw new ProviderFailure('ksef_http_'.$response->status(), in_array($response->status(), [408, 425], true));
        }

        return $response;
    }

    /** @return array{encrypted:string, id:string} */
    public function rsa(string $usage, string $message): array
    {
        $certificates = Cache::remember('finance.ksef.certificates.'.hash('sha256', $this->base), 900,
            fn (): array => $this->json('GET', '/security/public-key-certificates'));
        foreach ($certificates as $certificate) {
            if (! in_array($usage, $certificate['usage'] ?? [], true)) {
                continue;
            }
            try {
                if (Carbon::parse($certificate['validFrom'])->isFuture() || Carbon::parse($certificate['validTo'])->isPast()) {
                    continue;
                }
                $cert = $certificate['certificate'];
                $key = PublicKeyLoader::loadPublicKey("-----BEGIN CERTIFICATE-----\n".chunk_split($cert, 64, "\n")."-----END CERTIFICATE-----\n");
                if ($key instanceof PublicKey && $key->getLength() >= 2048) {
                    return ['encrypted' => base64_encode($key->withPadding(RSA::ENCRYPTION_OAEP)->withHash('sha256')->withMGFHash('sha256')->encrypt($message)),
                        'id' => (string) $certificate['publicKeyId']];
                }
            } catch (Throwable) {
                continue;
            }
        }

        throw new ProviderFailure('ksef_certificate', false);
    }

    public static function reference(mixed $value): string
    {
        $id = ProviderHttp::entry($value);
        if (! preg_match('/\A[A-Z0-9-]{8,64}\z/D', $id)) {
            throw new ProviderFailure('ksef_reference', false);
        }

        return $id;
    }
}
