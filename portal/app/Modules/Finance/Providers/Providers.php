<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Finance;

final class Providers
{
    public function get(string $operator, string $mode): PaymentProvider
    {
        if ($mode === 'DISABLED' || $mode !== Finance::mode()) {
            throw new ProviderFailure('mode_unavailable', false);
        }
        if ($mode === 'AUTOMATED_TEST') {
            if ($operator !== 'test') {
                throw new ProviderFailure('test_operator_only', false);
            }

            return new TestPaymentProvider((string) config('finance.test_key'));
        }
        if (! in_array($operator, ['p24', 'payu'], true)) {
            throw new ProviderFailure('operator_unavailable', false);
        }

        $settings = config('finance.providers.'.$operator.'.'.$mode);
        $keys = $operator === 'p24' ? ['merchant', 'pos', 'key', 'crc'] : ['merchant', 'secret', 'signature'];
        foreach ($keys as $key) {
            if (! is_scalar($settings[$key] ?? null) || (string) $settings[$key] === '') {
                throw new ProviderFailure('missing_credentials', false);
            }
        }

        return $operator === 'p24' ? new Przelewy24Provider($mode, $settings) : new PayUProvider($mode, $settings);
    }

    /** @return array<string,string> */
    public function available(string $mode): array
    {
        $operators = $mode === 'AUTOMATED_TEST' ? ['test' => 'Operator testowy'] : ['p24' => 'Przelewy24', 'payu' => 'PayU'];

        return array_filter($operators, function (string $operator) use ($mode): bool {
            try {
                $this->get($operator, $mode);

                return true;
            } catch (ProviderFailure) {
                return false;
            }
        }, ARRAY_FILTER_USE_KEY);
    }
}
