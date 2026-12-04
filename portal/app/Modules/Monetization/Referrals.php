<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Referrals
{
    public static function code(User $user): void
    {
        abort_unless(Monetization::settings()['referral_enabled'], 404);
        DB::table('mon_referral_codes')->insertOrIgnore([
            'authority_id' => $user->id, 'code' => (string) Str::ulid(), 'consent_at' => now(),
        ]);
    }

    public static function accept(User $user, string $code): void
    {
        abort_unless(Monetization::settings()['referral_enabled'], 404);
        DB::transaction(function () use ($user, $code): void {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $owner = DB::table('mon_referral_codes as r')->join('users as u', 'u.id', '=', 'r.authority_id')
                ->where('r.code', $code)->where('u.status', 'active')->whereNotNull('u.email_verified_at')->value('r.authority_id');
            if (! $owner || $owner === $user->id || DB::table('finance_orders')->where('user_id', $user->id)->exists()
                || ! DB::table('mon_referrals')->insertOrIgnore(['invitee_id' => $user->id, 'authority_id' => $owner, 'consent_at' => now()])) {
                Finance::fail('Kod nie może zostać przypisany do tego konta.');
            }
        }, 3);
    }

    public static function qualify(stdClass $order): void
    {
        $settings = Monetization::settings();
        if (! $settings['referral_enabled'] || $order->mode === 'AUTOMATED_TEST' && ! app()->environment('testing')
            || $order->gross < $settings['referral_min_gross'] || ! $order->captured_payment_id) {
            return;
        }
        DB::table('mon_referrals')->where('invitee_id', $order->user_id)->whereNull('order_id')->whereNull('revoked_at')
            ->when($order->authority_id, fn ($q) => $q->where('authority_id', '<>', $order->authority_id))
            ->update(['order_id' => $order->id, 'eligible_at' => Carbon::parse($order->paid_at)->addDays($settings['referral_wait_days'])]);
    }

    public static function settle(int $limit): void
    {
        $settings = Monetization::settings();
        if (! $settings['referral_enabled']) {
            return;
        }
        $rows = DB::table('mon_referrals as r')->join('finance_orders as o', 'o.id', '=', 'r.order_id')
            ->join('users as u', 'u.id', '=', 'r.authority_id')->join('users as i', 'i.id', '=', 'r.invitee_id')
            ->whereNull('r.rewarded_at')->whereNull('r.revoked_at')->where('r.eligible_at', '<=', now())
            ->where('o.mode', Finance::mode())->where('o.status', 'fulfilled')->where('o.refunded', 0)
            ->where(['u.status' => 'active', 'i.status' => 'active'])->whereNotNull('i.email_verified_at')
            ->whereExists(fn ($q) => $q->from('finance_settlements as s')->selectRaw('1')->whereColumn('s.payment_id', 'o.captured_payment_id')
                ->where('s.kind', 'payment')->whereColumn('s.gross', 'o.gross'))
            ->whereNotExists(fn ($q) => $q->from('finance_refunds as f')->selectRaw('1')->whereColumn('f.order_id', 'o.id')
                ->where('f.state', '<>', 'rejected'))
            ->orderBy('r.eligible_at')->limit($limit)->get(['r.invitee_id', 'r.order_id']);
        foreach ($rows as $item) {
            DB::transaction(function () use ($item, $settings): void {
                $order = DB::table('finance_orders')->where('id', $item->order_id)->lockForUpdate()->firstOrFail();
                $row = DB::table('mon_referrals')->where('invitee_id', $item->invitee_id)->lockForUpdate()->firstOrFail();
                if ($order->status !== 'fulfilled' || $order->refunded || $order->reserved_refund || $row->rewarded_at || $row->revoked_at) {
                    return;
                }
                $id = Credits::grant('referral:'.$item->order_id, null, $row->authority_id, null, null, 'publication', $settings['referral_units'], 90);
                DB::table('mon_referrals')->where('invitee_id', $row->invitee_id)->update(['reward_credit_id' => $id, 'rewarded_at' => now()]);
                Monetization::audit('referral.rewarded', null, $item->order_id);
                app(Notify::class)->record($row->authority_id, NotificationType::MonetizationCredits, 'mon-referral:'.$id,
                    null, 'Jednostki publikacji za rozliczone polecenie są dostępne w panelu.');
            }, 3);
        }
    }
}
