<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Finance;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use JsonException;
use stdClass;

final class PayUProvider implements PaymentProvider
{
    private readonly string $host;

    public function __construct(string $mode, private readonly array $credentials)
    {
        $this->host = $mode === 'SANDBOX' ? 'secure.snd.payu.com' : 'secure.payu.com';
    }

    public function merchant(): string
    {
        return (string) $this->credentials['merchant'];
    }

    public function register(stdClass $payment, stdClass $order): array
    {
        $buyer = Finance::unseal($order->buyer_cipher);
        $data = $this->api('POST', '/orders', [
            'merchantPosId' => $this->merchant(), 'extOrderId' => $payment->reference,
            'currencyCode' => $payment->currency, 'totalAmount' => (string) $payment->gross,
            'description' => $order->number, 'customerIp' => $buyer['purchase_ip'],
            'notifyUrl' => Finance::outboundUrl('finance.webhook.payu'),
            'continueUrl' => Finance::outboundUrl(isset($order->guest_owner_id) ? 'guest.finance.order' : 'finance.order', $order->public_id),
            'buyer' => ['email' => $buyer['email'], 'language' => 'pl'],
            'products' => [['name' => 'Usługi portalu '.$order->number, 'unitPrice' => (string) $payment->gross, 'quantity' => '1']],
        ]);
        if (($data['status']['statusCode'] ?? null) !== 'SUCCESS' || ($data['extOrderId'] ?? null) !== $payment->reference) {
            throw new ProviderFailure('payu_register_review', false);
        }

        return ['remote_id' => ProviderHttp::entry($data['orderId'] ?? null),
            'redirect' => ProviderHttp::redirect($data['redirectUri'] ?? null, $this->host)];
    }

    public function notification(string $kind, string $body, string $signature): array
    {
        $parts = [];
        foreach (explode(';', $signature) as $entry) {
            $pair = explode('=', trim($entry), 2);
            if (count($pair) === 2) {
                if (isset($parts[$pair[0]])) {
                    throw new ProviderFailure('signature', false);
                }
                $parts[$pair[0]] = $pair[1];
            }
        }
        if (($parts['algorithm'] ?? '') !== 'MD5'
            || ! hash_equals(md5($body.$this->credentials['signature']), (string) ($parts['signature'] ?? ''))) {
            throw new ProviderFailure('signature', false);
        }

        try {
            $input = Finance::decode($body);
        } catch (JsonException|\TypeError) {
            throw new ProviderFailure('invalid_notice', false);
        }
        $order = $input['order'] ?? [];
        $state = $order['status'] ?? '';
        if (! in_array($state, ['PENDING', 'WAITING_FOR_CONFIRMATION', 'COMPLETED', 'CANCELED'], true)) {
            throw new ProviderFailure('invalid_notice', false);
        }

        return ['reference' => ProviderHttp::entry($order['extOrderId'] ?? null),
            'remote_id' => ProviderHttp::entry($order['orderId'] ?? null), 'merchant' => ProviderHttp::entry($order['merchantPosId'] ?? null),
            'gross' => ProviderHttp::amount($order['totalAmount'] ?? null), 'currency' => ProviderHttp::entry($order['currencyCode'] ?? null),
            'state' => strtolower($state)];
    }

    public function verify(stdClass $payment, ?string $remoteId): array
    {
        $id = ProviderHttp::entry($remoteId ?? $payment->remote_id);
        $data = $this->api('GET', '/orders/'.rawurlencode($id));
        $order = $data['orders'][0] ?? [];
        ProviderHttp::verifiedAmount($order['totalAmount'] ?? null, $order['currencyCode'] ?? null,
            $order['merchantPosId'] ?? null, $order['extOrderId'] ?? null, $payment);
        if (($order['orderId'] ?? null) !== $id) {
            throw new ProviderFailure('transaction_mismatch', false);
        }

        return ['remote_id' => $id, 'state' => match ($order['status'] ?? '') {
            'COMPLETED' => 'captured',
            'CANCELED' => 'cancelled',
            default => 'pending',
        }];
    }

    public function refund(stdClass $payment, stdClass $refund): array
    {
        $data = $this->api('POST', '/orders/'.rawurlencode($payment->remote_id).'/refunds', ['refund' => [
            'description' => 'Zwrot '.$refund->public_id, 'amount' => (string) $refund->gross, 'extRefundId' => $refund->public_id,
        ]]);
        if (($data['orderId'] ?? null) !== $payment->remote_id) {
            throw new ProviderFailure('refund_mismatch', false);
        }

        return $this->refundResult($data['refund'] ?? [], $refund);
    }

    public function refundStatus(stdClass $payment, stdClass $refund): array
    {
        $data = $this->api('GET', '/orders/'.rawurlencode($payment->remote_id).'/refunds');
        foreach (($data['refunds'] ?? []) as $entry) {
            if (($entry['extRefundId'] ?? null) === $refund->public_id) {
                return $this->refundResult($entry, $refund);
            }
        }

        return ['remote_id' => $refund->remote_id, 'state' => 'pending'];
    }

    private function refundResult(array $result, stdClass $refund): array
    {
        if (($result['extRefundId'] ?? null) !== $refund->public_id || ($result['currencyCode'] ?? '') !== 'PLN'
            || ProviderHttp::amount($result['amount'] ?? null) !== (int) $refund->gross) {
            throw new ProviderFailure('refund_mismatch', false);
        }

        return ['remote_id' => ProviderHttp::entry($result['refundId'] ?? null), 'state' => match ($result['status'] ?? '') {
            'FINALIZED' => 'confirmed',
            'CANCELED' => 'rejected',
            default => 'pending',
        }];
    }

    private function api(string $method, string $path, array $data = []): array
    {
        $response = ProviderHttp::send(ProviderHttp::request()->withToken($this->token()), $method,
            'https://'.$this->host.'/api/v2_1'.$path, $method === 'GET' ? [] : ['json' => $data]);
        if ((! $response->successful() && ! ($path === '/orders' && $response->status() === 302))
            || ! is_array($payload = $response->json())) {
            throw new ProviderFailure('payu_http_'.$response->status(), $method === 'GET');
        }

        return $payload;
    }

    private function token(): string
    {
        $key = 'finance.payu.'.hash('sha256', $this->host.'|'.$this->merchant().'|'.$this->credentials['secret']);
        if (is_string($encrypted = Cache::get($key))) {
            return Crypt::decryptString($encrypted);
        }
        $response = ProviderHttp::send(ProviderHttp::request()->asForm(), 'POST',
            'https://'.$this->host.'/pl/standard/user/oauth/authorize', ['form_params' => [
                'grant_type' => 'client_credentials', 'client_id' => $this->merchant(), 'client_secret' => $this->credentials['secret'],
            ]]);
        $token = $response->json('access_token');
        $expires = $response->json('expires_in');
        if (! $response->successful() || ! is_string($token) || strlen($token) > 8192 || ! is_numeric($expires)) {
            throw new ProviderFailure('payu_oauth', false);
        }
        Cache::put($key, Crypt::encryptString($token), max(1, min((int) $expires - 60, 3000)));

        return $token;
    }
}
