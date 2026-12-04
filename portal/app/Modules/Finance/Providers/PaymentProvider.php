<?php

namespace App\Modules\Finance\Providers;

use stdClass;

interface PaymentProvider
{
    public function merchant(): string;

    /** @return array{remote_id:?string, redirect:string} */
    public function register(stdClass $payment, stdClass $order): array;

    /** @return array{reference:string, remote_id:string, merchant:string, gross:int, currency:string, state:string} */
    public function notification(string $kind, string $body, string $signature): array;

    /** @return array{remote_id:string, state:string} */
    public function verify(stdClass $payment, ?string $remoteId): array;

    /** @return array{remote_id:?string, state:string} */
    public function refund(stdClass $payment, stdClass $refund): array;

    /** @return array{remote_id:?string, state:string} */
    public function refundStatus(stdClass $payment, stdClass $refund): array;
}
