<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Finance;
use JsonException;
use stdClass;

final class Przelewy24Provider implements PaymentProvider
{
    private readonly string $host;

    public function __construct(string $mode, private readonly array $credentials)
    {
        $this->host = $mode === 'SANDBOX' ? 'sandbox.przelewy24.pl' : 'secure.przelewy24.pl';
    }

    public function merchant(): string
    {
        return (string) $this->credentials['merchant'];
    }

    public function register(stdClass $payment, stdClass $order): array
    {
        $fields = ['sessionId' => $payment->reference, 'merchantId' => (int) $this->merchant(),
            'amount' => (int) $payment->gross, 'currency' => $payment->currency];
        $data = $this->send('POST', '/transaction/register', $fields + [
            'posId' => (int) $this->credentials['pos'], 'description' => $order->number,
            'email' => Finance::unseal($order->buyer_cipher)['email'], 'country' => 'PL', 'language' => 'pl',
            'urlReturn' => Finance::outboundUrl(isset($order->guest_owner_id) ? 'guest.finance.order' : 'finance.order', $order->public_id),
            'urlStatus' => Finance::outboundUrl('finance.webhook.p24'),
            'timeLimit' => max(1, min(30, (int) abs(now()->diffInMinutes($order->expires_at)))),
            'sign' => $this->sign($fields),
        ]);
        $token = ProviderHttp::entry($data['token'] ?? null);

        return ['remote_id' => null, 'redirect' => 'https://'.$this->host.'/trnRequest/'.rawurlencode($token)];
    }

    public function notification(string $kind, string $body, string $signature): array
    {
        try {
            $input = Finance::decode($body);
        } catch (JsonException|\TypeError) {
            throw new ProviderFailure('invalid_notice', false);
        }
        $merchant = $this->id($input['merchantId'] ?? null);
        $reference = ProviderHttp::entry($input['sessionId'] ?? null);
        $remote = $this->id($input['orderId'] ?? null);
        $amount = ProviderHttp::amount($input['amount'] ?? null);
        $currency = $input['currency'] ?? null;
        if ((string) $merchant !== $this->merchant() || $currency !== 'PLN') {
            throw new ProviderFailure('invalid_notice', false);
        }
        if ($kind === 'refund') {
            $refund = ProviderHttp::entry($input['refundsUuid'] ?? null);
            $status = ProviderHttp::amount($input['status'] ?? null);
            $this->validate($input, ['orderId' => $remote, 'sessionId' => $reference, 'refundsUuid' => $refund,
                'merchantId' => $merchant, 'amount' => $amount, 'currency' => $currency, 'status' => $status]);
            $state = match ($status) {
                0 => 'confirmed',
                1 => 'rejected',
                default => 'pending',
            };
        } else {
            $pos = $this->id($input['posId'] ?? null);
            $originAmount = ProviderHttp::amount($input['originAmount'] ?? null);
            $statement = $input['statement'] ?? null;
            if ($pos !== (int) $this->credentials['pos'] || $originAmount !== $amount || ! is_string($statement) || strlen($statement) > 160) {
                throw new ProviderFailure('invalid_notice', false);
            }
            $this->validate($input, ['merchantId' => $merchant, 'posId' => $pos, 'sessionId' => $reference,
                'amount' => $amount, 'originAmount' => $originAmount, 'currency' => $currency, 'orderId' => $remote,
                'methodId' => ProviderHttp::amount($input['methodId'] ?? null), 'statement' => $statement]);
            $state = 'reported';
        }

        return ['reference' => $reference, 'remote_id' => (string) $remote, 'merchant' => (string) $merchant,
            'gross' => $amount, 'currency' => $currency, 'state' => $state, ...isset($refund) ? ['refund' => $refund] : []];
    }

    public function verify(stdClass $payment, ?string $remoteId): array
    {
        $transaction = $this->send('GET', '/transaction/by/sessionId/'.rawurlencode($payment->reference));
        ProviderHttp::verifiedAmount($transaction['amount'] ?? null, $transaction['currency'] ?? null,
            $transaction['merchantId'] ?? $this->merchant(), $transaction['sessionId'] ?? null, $payment);
        $status = ProviderHttp::amount($transaction['status'] ?? null);
        $remote = isset($transaction['orderId']) ? $this->id($transaction['orderId']) : null;
        if ($remoteId && (string) $remote !== $remoteId) {
            throw new ProviderFailure('transaction_mismatch', false);
        }
        if ($status === 1 && $remote !== null) {
            $signed = ['sessionId' => $payment->reference, 'orderId' => $remote, 'amount' => (int) $payment->gross,
                'currency' => $payment->currency];
            $verified = $this->send('PUT', '/transaction/verify', $signed + ['merchantId' => (int) $this->merchant(),
                'posId' => (int) $this->credentials['pos'], 'sign' => $this->sign($signed)]);
            if (($verified['status'] ?? null) !== 'success') {
                throw new ProviderFailure('verify_pending');
            }
            $status = 2;
        }

        return ['remote_id' => (string) $remote, 'state' => match ($status) {
            2 => $remote ? 'captured' : 'pending',
            3 => 'review',
            default => 'pending',
        }];
    }

    public function refund(stdClass $payment, stdClass $refund): array
    {
        $response = $this->send('POST', '/transaction/refund', [
            'requestId' => $refund->public_id, 'refundsUuid' => $refund->public_id,
            'urlStatus' => Finance::outboundUrl('finance.webhook.p24.refund'),
            'refunds' => [['orderId' => $this->id($payment->remote_id), 'sessionId' => $payment->reference,
                'amount' => (int) $refund->gross, 'description' => 'Zwrot '.$refund->public_id]],
        ]);
        $result = $response[0] ?? null;
        if (! is_array($result) || (string) ($result['orderId'] ?? '') !== $payment->remote_id
            || ($result['sessionId'] ?? '') !== $payment->reference || ProviderHttp::amount($result['amount'] ?? null) !== (int) $refund->gross
            || ! in_array($result['status'] ?? null, [true, 1, '1'], true)) {
            throw new ProviderFailure('refund_review', false);
        }

        return ['remote_id' => $refund->public_id, 'state' => 'pending'];
    }

    public function refundStatus(stdClass $payment, stdClass $refund): array
    {
        // This contract reports each partial refund through its individually signed notification.
        return ['remote_id' => $refund->public_id, 'state' => 'pending'];
    }

    private function send(string $method, string $path, array $fields = []): array
    {
        $http = ProviderHttp::request()->withBasicAuth((string) $this->credentials['pos'], (string) $this->credentials['key']);
        $response = ProviderHttp::send($http, $method, 'https://'.$this->host.'/api/v1'.$path,
            $method === 'GET' ? [] : ['json' => $fields]);
        if ($method === 'GET' && $response->status() === 404) {
            throw new ProviderFailure('remote_not_found');
        }
        if (! $response->successful() || ! is_array($data = $response->json('data'))) {
            throw new ProviderFailure('p24_http_'.$response->status(), $method === 'GET');
        }

        return $data;
    }

    private function sign(array $fields): string
    {
        return hash('sha384', Finance::json($fields + ['crc' => (string) $this->credentials['crc']]));
    }

    private function validate(array $body, array $fields): void
    {
        if (! is_string($body['sign'] ?? null) || ! hash_equals($this->sign($fields), strtolower($body['sign']))) {
            throw new ProviderFailure('signature', false);
        }
    }

    private function id(mixed $value): int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/\A[1-9][0-9]{0,17}\z/D', (string) $value)) {
            throw new ProviderFailure('identifier', false);
        }

        return (int) $value;
    }
}
