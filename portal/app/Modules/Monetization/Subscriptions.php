<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Delivery;
use App\Modules\Finance\Finance;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

final class Subscriptions
{
    public const AUTOMATIC_RENEWAL = false;

    public static function grant(?stdClass $site, stdClass $order, stdClass $item, array $data, string $origin = 'subscription'): int
    {
        if (! $site || (int) $site->owner_id !== (int) $order->authority_id) {
            throw new ProviderFailure('subscription_authority_changed', false);
        }
        $last = DB::table('company_grants')->where('company_id', $site->id)->whereNull('revoked_at')
            ->where('ends_at', '>', now())->latest('ends_at')->lockForUpdate()->first(['ends_at']);
        $start = $last ? Carbon::parse($last->ends_at) : now();
        $end = $data['months'] ? $start->copy()->setTimezone('Europe/Warsaw')->addMonthsNoOverflow($data['months'])->utc()
            : $start->copy()->addDays($data['days']);
        $id = DB::table('company_grants')->insertGetId([
            'company_id' => $site->id, 'tier' => $data['tier'], 'actor_id' => $order->user_id,
            'reason' => 'Zamówienie '.$order->number, 'starts_at' => $start, 'ends_at' => $end,
            'finance_item_id' => $item->id, 'origin' => $origin, 'term_days' => $data['months'] ? null : $data['days'],
            'term_months' => $data['months'] ?: null,
            'rules_snapshot' => DB::table('company_tiers')->where('code', $data['tier'])->value('rules'),
        ]);
        if ($origin === 'subscription') {
            DB::table('mon_subscription_preferences')->updateOrInsert(['company_id' => $site->id], [
                'authority_id' => $site->owner_id, 'renewal_sku' => $item->sku, 'cancelled_at' => null, 'updated_at' => now(),
            ]);
        }
        foreach (['answers' => 'answer', 'contacts' => 'contact'] as $key => $kind) {
            if ($data[$key] ?? 0) {
                Delivery::leads($order, $item, $site, ['kind' => $kind, 'units' => $data[$key]], $kind === 'answer' ? 100 : 101, $start, $end);
            }
        }
        Monetization::audit('subscription.term', (int) $order->user_id, $id, ['tier' => $data['tier'], 'origin' => $origin]);

        return $id;
    }

    public static function cancel(stdClass $site, User $owner): void
    {
        DB::transaction(function () use ($site, $owner): void {
            $current = DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $current->owner_id === $owner->id, 403);
            DB::table('mon_subscription_preferences')->updateOrInsert(['company_id' => $site->id], [
                'authority_id' => $owner->id, 'renewal_sku' => null, 'cancelled_at' => now(), 'updated_at' => now(),
            ]);
            Monetization::audit('subscription.preferences_cancelled', $owner->id, $site->id);
        }, 3);
    }

    public static function trial(stdClass $site, User $owner): void
    {
        DB::transaction(function () use ($site, $owner): void {
            $current = DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->firstOrFail();
            $settings = Monetization::settings();
            $days = $settings['trial_days'];
            $now = now();
            abort_unless((int) $current->owner_id === $owner->id, 403);
            if (! $settings['trial_enabled'] || $current->state !== 'published' || $current->verified_until <= $now->toDateTimeString()
                || ! in_array($days, [7, 14, 30], true) || DB::table('company_grants')->where('company_id', $site->id)
                    ->where(fn ($q) => $q->whereNotNull('finance_item_id')->orWhere('ends_at', '>', $now))->exists()) {
                Finance::fail('Ta firma nie kwalifikuje się do okresu próbnego.');
            }
            $hash = hash_hmac('sha256', 'trial:nip:'.$current->nip, (string) config('app.key'));
            if (DB::table('mon_trials')->where('company_id', $site->id)->orWhere('authority_id', $owner->id)->orWhere('legal_hash', $hash)->exists()) {
                Finance::fail('Wykorzystano już okres próbny.');
            }
            $id = DB::table('company_grants')->insertGetId([
                'company_id' => $site->id, 'tier' => 'premium', 'actor_id' => $owner->id, 'reason' => 'Bezpłatny okres próbny',
                'starts_at' => $now, 'ends_at' => $now->copy()->addDays($days), 'origin' => 'trial', 'term_days' => $days,
                'rules_snapshot' => DB::table('company_tiers')->where('code', 'premium')->value('rules'),
            ]);
            if (! DB::table('mon_trials')->insertOrIgnore(['company_id' => $site->id, 'authority_id' => $owner->id,
                'legal_hash' => $hash, 'grant_id' => $id, 'granted_at' => $now])) {
                Finance::fail('Wykorzystano już okres próbny.');
            }
            Monetization::audit('subscription.trial', $owner->id, $id);
        }, 3);
    }

    public static function notifyBoundaries(int $limit): void
    {
        foreach (['start' => ['starts_at', 'Rozpoczął się okres dostępu'], 'end' => ['ends_at', 'Zakończył się okres dostępu']] as $type => [$date, $label]) {
            $column = $type.'_notice_at';
            $rows = DB::table('company_grants as g')->join('company_sites as c', 'c.id', '=', 'g.company_id')
                ->whereIn('g.origin', ['subscription', 'bundle', 'trial'])->whereNull('g.revoked_at')->whereNull('g.'.$column)
                ->where('g.'.$date, '<=', now())->orderBy('g.'.$date)->limit($limit)->get(['g.id', 'g.tier', 'c.owner_id', 'c.public_id']);
            foreach ($rows as $grant) {
                DB::transaction(static function () use ($grant, $column, $type, $label): void {
                    if (DB::table('company_grants')->where('id', $grant->id)->whereNull('revoked_at')->whereNull($column)->update([$column => now()])) {
                        app(Notify::class)->record($grant->owner_id, NotificationType::MonetizationPlan, 'mon-plan:'.$grant->id.':'.$type,
                            $grant->public_id, $label.' · '.ucfirst($grant->tier));
                    }
                }, 3);
            }
        }
    }

    public static function remind(int $budget): void
    {
        $due = DB::table('company_grants as g')->join('company_sites as c', 'c.id', '=', 'g.company_id')
            ->leftJoin('mon_subscription_preferences as p', fn ($j) => $j->on('p.company_id', '=', 'g.company_id')->on('p.authority_id', '=', 'c.owner_id'))
            ->whereIn('g.origin', ['subscription', 'bundle', 'trial'])->whereNull('g.revoked_at')->whereNull('g.scheduled_notice_at')
            ->where('g.ends_at', '>', now())->where('g.ends_at', '<=', now()->addDays(7))
            ->orderBy('g.ends_at')->limit($budget)->get(['g.id', 'g.origin', 'g.ends_at', 'c.owner_id', 'c.public_id', 'p.cancelled_at']);
        foreach ($due as $grant) {
            DB::transaction(function () use ($grant): void {
                $updated = DB::table('company_grants')->where('id', $grant->id)->whereNull('revoked_at')->whereNull('scheduled_notice_at')
                    ->update(['scheduled_notice_at' => now()]);
                if ($updated && ($grant->origin === 'trial' || $grant->cancelled_at === null)) {
                    $date = Carbon::parse($grant->ends_at)->setTimezone('Europe/Warsaw')->format('d.m.Y');
                    app(Notify::class)->record($grant->owner_id, NotificationType::MonetizationPlan, 'mon-plan:'.$grant->id,
                        $grant->public_id, 'Okres dostępu kończy się '.$date.'. Kolejny okres opłacisz w panelu firmy.');
                }
            }, 3);
        }
    }
}
