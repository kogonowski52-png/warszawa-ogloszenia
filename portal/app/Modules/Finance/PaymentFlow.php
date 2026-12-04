<?php

namespace App\Modules\Finance;

use App\Modules\Advertising\AdBookings;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Providers;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PaymentFlow
{
    public function __construct(private Providers $providers, private Refunds $refunds) {}

    /** @param array<string,mixed> $notice */
    public function accept(string $operator, string $kind, array $notice): bool
    {
        $mode = Finance::mode();

        return DB::transaction(function () use ($operator, $kind, $notice, $mode): bool {
            $payment = DB::table('finance_payments')->where(['reference' => $notice['reference'], 'provider' => $operator,
                'mode' => $mode, 'merchant' => $notice['merchant']])->first();
            if (! $payment) {
                Finance::issue('notice:'.hash('sha256', Finance::json([$operator, $mode, $notice['reference']])), 'unknown_notice', details: ['provider' => $operator]);

                return false;
            }
            $order = $this->lockOrder($payment->order_id);
            $payment = DB::table('finance_payments')->where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($notice['currency'] !== $payment->currency || ($kind === 'payment' && $notice['gross'] !== (int) $payment->gross)
                || ($payment->remote_id !== null && $payment->remote_id !== $notice['remote_id'])) {
                Finance::issue('notice_mismatch:'.$payment->id, 'transaction_mismatch', $order->id);

                return false;
            }
            if ($kind === 'refund') {
                return $payment->state === 'captured' && $this->refunds->acceptNotice($order, $payment, $notice);
            }
            $inserted = DB::table('finance_payment_events')->insertOrIgnore(['payment_id' => $payment->id,
                'fingerprint' => hash('sha256', Finance::json($notice)), 'remote_id' => $notice['remote_id'],
                'state' => $notice['state'], 'created_at' => now()]);
            if ($inserted && $payment->state !== 'captured') {
                Finance::audit('payment.notice_received', $order->id, entity: $payment->id, details: ['provider' => $operator, 'state' => $notice['state']]);
                if (in_array($notice['state'], ['reported', 'completed'], true) && $order->status === 'pending') {
                    DB::table('finance_orders')->where('id', $order->id)->update(['status' => 'verifying']);
                }
                FinanceWork::queue('verify', $payment->id, true);
            }

            return true;
        }, 3);
    }

    public function register(int $paymentId): void
    {
        $payment = DB::table('finance_payments')->where('id', $paymentId)->firstOrFail();
        $provider = $this->providers->get($payment->provider, $payment->mode);
        if ($provider->merchant() !== $payment->merchant) {
            throw new ProviderFailure('merchant_rotated', false);
        }
        $order = DB::transaction(function () use ($payment): ?stdClass {
            $order = $this->lockOrder($payment->order_id);
            $current = DB::table('finance_payments')->where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($current->state === 'unknown') {
                throw new ProviderFailure('registration_uncertain', false);
            }
            if ($current->state !== 'registering' || $order->status !== 'pending' || $order->expires_at <= now()->toDateTimeString()) {
                return null;
            }
            DB::table('finance_payments')->where('id', $payment->id)->update(['state' => 'unknown']);
            Finance::audit('payment.registration_started', $order->id, entity: $payment->id);

            return $order;
        }, 3);
        if (! $order) {
            return;
        }
        try {
            $result = $provider->register($payment, $order);
        } catch (ProviderFailure) {
            // The operator may have accepted the request. Never issue a second registration blindly.
            throw new ProviderFailure('registration_uncertain', false);
        }
        DB::transaction(function () use ($order, $payment, $result): void {
            $this->lockOrder($order->id);
            $row = DB::table('finance_payments')->where('id', $payment->id);
            $current = (clone $row)->lockForUpdate()->firstOrFail();
            if ($current->state === 'unknown') {
                $row->update(['state' => 'open', 'remote_id' => $result['remote_id'], 'redirect_cipher' => Crypt::encryptString($result['redirect'])]);
                Finance::audit('payment.registered', $order->id, entity: $payment->id);
            }
        }, 3);
    }

    public function verify(int $paymentId): void
    {
        $payment = DB::table('finance_payments')->where('id', $paymentId)->firstOrFail();
        if ($payment->state === 'captured') {
            return;
        }
        $remote = DB::table('finance_payment_events')->where('payment_id', $payment->id)->latest('id')->value('remote_id') ?? $payment->remote_id;
        if ($payment->provider === 'test' && ! DB::table('finance_payment_events')->where('payment_id', $payment->id)->exists()) {
            throw new ProviderFailure('no_test_evidence');
        }
        if ($payment->provider === 'payu' && $remote === null) {
            throw new ProviderFailure('remote_reference_missing', false);
        }
        $provider = $this->providers->get($payment->provider, $payment->mode);
        if ($provider->merchant() !== $payment->merchant) {
            throw new ProviderFailure('merchant_rotated', false);
        }
        $result = $provider->verify($payment, $remote);
        if ($result['state'] === 'pending') {
            throw new ProviderFailure('payment_pending');
        }
        if ($result['state'] === 'review') {
            throw new ProviderFailure('payment_review', false);
        }
        DB::transaction(function () use ($payment, $result): void {
            $order = $this->lockOrder($payment->order_id);
            $query = DB::table('finance_payments')->where('id', $payment->id);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            if ($current->state === 'captured') {
                return;
            }
            if ($current->remote_id && $result['remote_id'] !== $current->remote_id) {
                throw new ProviderFailure('transaction_mismatch', false);
            }
            if (DB::table('finance_payments')->where(['provider' => $payment->provider, 'merchant' => $payment->merchant, 'mode' => $payment->mode,
                'remote_id' => $result['remote_id']])->where('id', '<>', $payment->id)->exists()) {
                throw new ProviderFailure('duplicate_remote_transaction', false);
            }
            $orderQuery = DB::table('finance_orders')->where('id', $order->id);
            if ($result['state'] === 'cancelled') {
                $query->update(['state' => 'cancelled', 'redirect_cipher' => null]);
                if (! $order->paid_at && in_array($order->status, ['pending', 'verifying'], true)) {
                    $orderQuery->update(['status' => 'cancelled']);
                    $this->releaseCoupons($order->id);
                    AdBookings::releaseOrder($order->id, 'cancelled');
                    Finance::audit('payment.cancelled', $order->id, entity: $payment->id);
                }

                return;
            }
            $query->update(['state' => 'captured', 'remote_id' => $result['remote_id'], 'captured_at' => now(), 'redirect_cipher' => null]);
            $late = ! in_array($order->status, ['pending', 'verifying'], true) || $order->expires_at <= now()->toDateTimeString();
            $late = AdBookings::capture($order->id, $late);
            $orderQuery->update(['paid_at' => now(), 'captured_payment_id' => $payment->id, 'status' => $late ? 'review' : 'paid',
                'delivery_status' => $late ? 'review' : 'queued']);
            DB::table('finance_coupon_uses')->where(['order_id' => $order->id, 'status' => 'reserved'])->update(['status' => 'used']);
            Finance::audit('payment.captured', $order->id, entity: $payment->id, details: ['provider' => $payment->provider, 'late' => $late]);
            FinanceWork::queue('documents', $order->id, true);
            if ($late) {
                Finance::issue('payment_late:'.$payment->id, 'payment_late', $order->id);
            } else {
                FinanceWork::queue('fulfil', $order->id);
            }
        }, 3);
    }

    public function expire(): void
    {
        $candidates = DB::table('finance_orders')->whereIn('status', ['pending', 'verifying'])
            ->where('expires_at', '<=', now())->orderBy('expires_at')->limit(15)->pluck('id');
        foreach ($candidates as $id) {
            DB::transaction(function () use ($id): void {
                $order = $this->lockOrder($id);
                if (in_array($order->status, ['pending', 'verifying'], true) && $order->expires_at <= now()->toDateTimeString()) {
                    DB::table('finance_orders')->where('id', $id)->update(['status' => 'expired']);
                    $this->releaseCoupons($id);
                    AdBookings::releaseOrder($id, 'expired');
                    Finance::audit('order.expired', $id);
                    $payment = DB::table('finance_payments')->where('order_id', $id)->first();
                    if ($payment && $payment->provider !== 'test' && $payment->state !== 'registering') {
                        FinanceWork::queue('verify', $payment->id, true);
                    }
                }
            }, 3);
        }
    }

    public function scheduleChecks(): void
    {
        $mode = Finance::mode();
        if (! in_array($mode, ['SANDBOX', 'LIVE'], true)) {
            return;
        }
        $waiting = DB::table('finance_payments as p')->where('p.mode', $mode)->whereIn('p.state', ['open', 'unknown', 'verifying'])
            ->where('p.created_at', '<', now()->subMinutes(3))->where('p.created_at', '>', now()->subDays(3))
            ->where(fn ($query) => $query->where('p.provider', 'p24')->orWhereNotNull('p.remote_id'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('finance_work as w')
                ->whereColumn('w.entity_id', 'p.id')->where('w.kind', 'verify'))
            ->orderBy('p.created_at')->limit(6)->pluck('p.id');
        foreach ($waiting as $id) {
            FinanceWork::queue('verify', $id);
        }
    }

    private function lockOrder(int $id): stdClass
    {
        return DB::table('finance_orders')->where('id', $id)->lockForUpdate()->firstOrFail();
    }

    private function releaseCoupons(int $id): void
    {
        DB::table('finance_coupon_uses')->where(['order_id' => $id, 'status' => 'reserved'])->update(['status' => 'released']);
    }
}
