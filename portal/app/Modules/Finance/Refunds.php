<?php

namespace App\Modules\Finance;

use App\Modules\Advertising\AdBookings;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Providers;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Monetization\Credits;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Refunds
{
    public function __construct(private Providers $providers) {}

    public function request(User|GuestOwner $actor, int $orderId, int $gross, string $key, string $reason): stdClass
    {
        return DB::transaction(function () use ($actor, $orderId, $gross, $key, $reason): stdClass {
            $query = DB::table('finance_orders')->where('id', $orderId);
            $order = (clone $query)->lockForUpdate()->firstOrFail();
            $duplicate = DB::table('finance_refunds')->where(['order_id' => $orderId, 'request_key' => $key])->first();
            $requester = GuestOwner::key($actor, 'request_by');
            if ($duplicate) {
                if ((int) $duplicate->gross !== $gross || ($actor instanceof GuestOwner ? $duplicate->guest_owner_id : $duplicate->request_by) !== $actor->id
                    || Finance::unseal($duplicate->reason_cipher)['reason'] !== $reason) {
                    Finance::fail('Wniosek z tym identyfikatorem już istnieje.', 'refund');
                }

                return $duplicate;
            }
            if (DB::table('finance_refunds')->where('order_id', $orderId)->where('state', '<>', 'rejected')->count() >= 40) {
                Finance::fail('Osiągnięto limit dyspozycji zwrotu dla zamówienia.', 'refund');
            }
            if (! $order->captured_payment_id || $gross <= 0 || $gross > $order->gross - $order->refunded - $order->reserved_refund) {
                Finance::fail('Kwota przekracza dostępne saldo zwrotu.', 'refund');
            }
            $query->increment('reserved_refund', $gross);
            $id = DB::table('finance_refunds')->insertGetId($requester + ['public_id' => (string) Str::ulid(), 'order_id' => $orderId,
                'payment_id' => $order->captured_payment_id, 'request_key' => $key, 'gross' => $gross,
                'reason_cipher' => Finance::seal(['reason' => $reason]), 'state' => 'requested', 'created_at' => now(),
                'two_person' => $gross >= (int) Finance::settings()['refund_second_gross']]);
            Finance::audit('refund.requested', $orderId, $actor instanceof User ? $actor->id : null, $id, ['gross' => $gross]);

            return DB::table('finance_refunds')->where('id', $id)->firstOrFail();
        }, 3);
    }

    public function decide(User $actor, int $refundId, bool $approve): void
    {
        $refund = DB::table('finance_refunds')->where('id', $refundId)->firstOrFail();
        DB::transaction(function () use ($actor, $refund, $approve): void {
            $order = DB::table('finance_orders')->where('id', $refund->order_id)->lockForUpdate()->firstOrFail();
            $query = DB::table('finance_refunds')->where('id', $refund->id);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            if ($current->state !== 'requested' || ($current->two_person && $current->request_by === $actor->id)) {
                Finance::fail('Ten wniosek jest już rozpatrzony lub wymaga decyzji drugiej osoby.', 'refund');
            }
            $state = $approve ? 'approved' : 'rejected';
            $query->update(['state' => $state, 'approve_by' => $actor->id]);
            if ($approve) {
                FinanceWork::queue('refund_send', $current->id);
            } else {
                DB::table('finance_orders')->where('id', $order->id)->decrement('reserved_refund', $current->gross);
            }
            Finance::audit('refund.'.$state, $order->id, $actor->id, $current->id);
        }, 3);
    }

    public function process(int $id, bool $send): void
    {
        $refund = DB::table('finance_refunds')->where('id', $id)->firstOrFail();
        if (! in_array($refund->state, ['approved', 'sending', 'pending', 'review'], true) || (! $send && $refund->state === 'approved')) {
            return;
        }
        $payment = DB::table('finance_payments')->where('id', $refund->payment_id)->firstOrFail();
        $provider = $this->providers->get($payment->provider, $payment->mode);
        if ($provider->merchant() !== $payment->merchant || $payment->state !== 'captured') {
            throw new ProviderFailure('refund_payment_mismatch', false);
        }
        $updated = $send ? DB::table('finance_refunds')->where(['id' => $id, 'state' => 'approved'])->update(['state' => 'sending']) : 0;
        if ($updated) {
            try {
                $result = $provider->refund($payment, $refund);
            } catch (ProviderFailure) {
                FinanceWork::queue('refund_poll', $id, true);
                throw new ProviderFailure('refund_uncertain', false);
            }
        } else {
            $result = $provider->refundStatus($payment, $refund);
        }
        DB::transaction(function () use ($refund, $result): void {
            $order = DB::table('finance_orders')->where('id', $refund->order_id)->lockForUpdate()->firstOrFail();
            $current = DB::table('finance_refunds')->where('id', $refund->id)->lockForUpdate()->firstOrFail();
            $this->apply($order, $current, $result['state'], $result['remote_id']);
        }, 3);
        if ($result['state'] === 'pending') {
            if (! $send) {
                throw new ProviderFailure('refund_pending');
            }
            FinanceWork::queue('refund_poll', $id, true);
        }
    }

    public function acceptNotice(stdClass $order, stdClass $payment, array $notice): bool
    {
        $refund = DB::table('finance_refunds')->where(['payment_id' => $payment->id, 'public_id' => $notice['refund'] ?? ''])
            ->lockForUpdate()->first();
        if (! $refund || (int) $refund->gross !== $notice['gross'] || in_array($refund->state, ['requested', 'approved'], true)) {
            Finance::issue('refund_notice:'.$payment->id, 'refund_notice_mismatch', $order->id);

            return false;
        }
        $this->apply($order, $refund, $notice['state'], $refund->public_id);

        return true;
    }

    private function apply(stdClass $order, stdClass $refund, string $state, ?string $remote): void
    {
        if (in_array($refund->state, ['confirmed', 'rejected'], true)) {
            if (in_array($state, ['confirmed', 'rejected'], true) && $state !== $refund->state) {
                Finance::issue('refund_conflict:'.$refund->id, 'refund_status_conflict', $order->id);
            }

            return;
        }
        if ($refund->remote_id && $remote && $refund->remote_id !== $remote) {
            throw new ProviderFailure('refund_identifier_mismatch', false);
        }
        DB::table('finance_refunds')->where('id', $refund->id)->update(['state' => $state, 'remote_id' => $remote ?? $refund->remote_id,
            'confirmed_at' => $state === 'confirmed' ? now() : null,
            'total_after' => $state === 'confirmed' ? $order->refunded + $refund->gross : null]);
        if ($state === 'confirmed' || $state === 'rejected') {
            $query = DB::table('finance_orders')->where('id', $order->id);
            $query->decrement('reserved_refund', $refund->gross);
            if ($state === 'confirmed') {
                $refunded = $order->refunded + $refund->gross;
                $query->update(['refunded' => $refunded, 'status' => $refunded === (int) $order->gross ? 'refunded' : 'partially_refunded']);
                FinanceWork::queue('documents', $order->id, true);
                AdBookings::releaseOrder($order->id, 'refunded', $refunded !== (int) $order->gross);
                if ($refunded === (int) $order->gross) {
                    Credits::revokeOrder($order);
                }
                if ($order->delivery_status === 'done') {
                    Finance::issue('refund_entitlements:'.$refund->id, 'refund_entitlements', $order->id);
                }
            }
        }
        if ($refund->state !== $state) {
            Finance::audit('refund.'.$state, $order->id, entity: $refund->id, details: ['gross' => $refund->gross, 'previous' => $refund->state]);
        }
    }
}
