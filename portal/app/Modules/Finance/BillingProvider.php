<?php

namespace App\Modules\Finance;

interface BillingProvider
{
    /** Create the required documents from the historical order snapshot. */
    public function issue(int $orderId): void;
}
