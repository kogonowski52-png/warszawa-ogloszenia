<?php

namespace App\Modules\Finance\Providers;

use RuntimeException;

final class ProviderFailure extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly bool $retry = true)
    {
        parent::__construct('Operacja zewnętrzna: '.$reason);
    }
}
