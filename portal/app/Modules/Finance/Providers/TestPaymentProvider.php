<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Finance;
use JsonException;
use stdClass;

final class TestPaymentProvider implements PaymentProvider
{
    public function __construct(private readonly string $key)
    {
        if (Finance::mode() !== 'AUTOMATED_TEST') {
            throw new ProviderFailure('test_operator_unavailable', false);
        }
    }

    public function merchant(): string
    {
        return 'automated-test';
    }

    public function register(stdClass $payment, stdClass $order): array
    {
        return ['remote_id' => 'TEST-'.$payment->reference, 'redirect' => Finance::outboundUrl(isset($order->guest_owner_id) ? 'guest.finance.test.form' : 'finance.test.form', $order->public_id)];
    }

    public function notification(string $kind, string $body, string $signature): array
    {
        if (! hash_equals(hash_hmac('sha256', $body, $this->key), $signature)) {
            throw new ProviderFailure('signature', false);
        }
        try {
            $notice = Finance::decode($body);
        } catch (JsonException|\TypeError) {
            throw new ProviderFailure('invalid_notice', false);
        }

        return ['reference' => ProviderHttp::entry($notice['reference'] ?? null),
            'remote_id' => ProviderHttp::entry($notice['remote_id'] ?? null), 'merchant' => $this->merchant(),
            'gross' => ProviderHttp::amount($notice['gross'] ?? null), 'currency' => ProviderHttp::entry($notice['currency'] ?? null),
            'state' => 'reported'];
    }

    public function verify(stdClass $payment, ?string $remoteId): array
    {
        return ['remote_id' => (string) $remoteId, 'state' => $remoteId === 'TEST-'.$payment->reference ? 'captured' : 'pending'];
    }

    public function refund(stdClass $payment, stdClass $refund): array
    {
        return $this->refundStatus($payment, $refund);
    }

    public function refundStatus(stdClass $payment, stdClass $refund): array
    {
        return ['remote_id' => 'TEST-'.$refund->public_id, 'state' => 'confirmed'];
    }
}
