<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

final class Credits
{
    public static function grant(string $source, ?int $item, int $owner, ?int $company, ?int $category, string $kind, int $units, int $days, array $options = []): int
    {
        $now = now();

        return DB::table('mon_credits')->insertGetId([
            'source_key' => $source, 'finance_item_id' => $item, 'authority_id' => $owner, 'company_id' => $company,
            'category_id' => $category, 'kind' => $kind, 'options' => Finance::json($options), 'total' => $units,
            'remaining' => $units, 'starts_at' => $now, 'expires_at' => $now->copy()->addDays($days),
        ]);
    }

    public static function wallet(int $owner, string $kind): Builder
    {
        return DB::table('mon_credits')->where(['authority_id' => $owner, 'kind' => $kind])->whereNull('revoked_at')
            ->where('remaining', '>', 0)->where('starts_at', '<=', now())->where('expires_at', '>', now());
    }

    public static function eligible(Listing $listing, int $owner, string $kind, bool $lock = false, ?int $active = null): Builder
    {
        $data = $listing->working();
        $category = (int) $data['category_id'];
        $ancestors = [];
        while ($category && count($ancestors) < 12 && ! in_array($category, $ancestors, true)) {
            $ancestors[] = $category;
            $category = (int) DB::table('categories')->where('id', $category)->value('parent_id');
        }
        $company = self::company($listing, $owner);
        $query = self::wallet($owner, $kind)
            ->where(fn (Builder $q) => $q->whereNull('company_id')->orWhere('company_id', $company))
            ->where(fn (Builder $q) => $q->whereNull('category_id')->orWhereIn('category_id', $ancestors))
            ->when($active !== null, fn (Builder $q) => $q->whereRaw("COALESCE(JSON_EXTRACT(options,'$.active_limit')+0, 120) > ?", [$active]))
            ->where(function (Builder $q) use ($ancestors): void {
                $q->whereNull(DB::raw("JSON_EXTRACT(options,'$.categories')"))->orWhereRaw("JSON_LENGTH(options,'$.categories') = 0");
                foreach ($ancestors as $categoryId) {
                    $q->orWhereRaw("JSON_CONTAINS(options, ?, '$.categories')", [(string) $categoryId]);
                }
            })
            ->orderByRaw('category_id IS NULL, company_id IS NULL')->orderBy('expires_at')->orderBy('id');

        return $lock ? $query->lockForUpdate() : $query;
    }

    public static function company(Listing $listing, int $owner): ?int
    {
        $legacy = $listing->working()['company_id'] ?? null;
        if (! $listing->company_site_id && ! $legacy) {
            return null;
        }
        $id = DB::table('company_sites')->where('owner_id', $owner)->where('state', '<>', 'suspended')
            ->where($listing->company_site_id ? ['id' => $listing->company_site_id] : ['profile_user_id' => $legacy])->value('id');

        return $id ? (int) $id : null;
    }

    public static function consume(stdClass $credit, int $actor, ?int $listing, ?int $company): int
    {
        if (DB::table('mon_credits')->where('id', $credit->id)->where('remaining', '>', 0)
            ->whereNull('revoked_at')->where('expires_at', '>', now())->decrement('remaining') !== 1) {
            Finance::fail('Pakiet nie ma już dostępnej jednostki.');
        }

        if ($credit->remaining === 1) {
            app(Notify::class)->record($credit->authority_id, NotificationType::MonetizationCredits, 'mon-empty:'.$credit->id,
                null, 'Wykorzystano ostatnią jednostkę pakietu.');
        }

        return DB::table('mon_credit_uses')->insertGetId([
            'credit_id' => $credit->id, 'actor_id' => $actor, 'listing_id' => $listing, 'company_id' => $company,
            'kind' => $credit->kind, 'created_at' => now(),
        ]);
    }

    public static function extraPhotos(Listing $listing): int
    {
        return (int) DB::table('mon_credit_uses as u')->join('mon_credits as c', 'c.id', '=', 'u.credit_id')
            ->where('u.listing_id', $listing->id)->where('u.kind', 'photos')->whereNull('c.revoked_at')
            ->latest('u.id')->selectRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(c.options, '$.extra')) AS UNSIGNED) AS extra")->first()?->extra;
    }

    public static function revokeOrder(stdClass $order): void
    {
        $ids = DB::table('finance_items')->where('order_id', $order->id)->pluck('id');
        $now = now();
        DB::table('mon_credits')->whereIn('finance_item_id', $ids)->whereNull('revoked_at')
            ->update(['revoked_at' => $now, 'remaining' => 0]);
        $uses = DB::table('mon_credit_uses')->whereIn('credit_id', DB::table('mon_credits')->whereIn('finance_item_id', $ids)->select('id'))
            ->select('id');
        $promos = DB::table('mon_promotions')->where(fn (Builder $q) => $q->whereIn('finance_item_id', $ids)->orWhereIn('credit_use_id', $uses))
            ->whereNotIn('state', ['ended', 'cancelled', 'refunded'])->lockForUpdate()->pluck('id');
        if ($promos->isNotEmpty()) {
            DB::table('mon_promotions')->whereIn('id', $promos)->update(['state' => 'refunded', 'next_check_at' => null]);
            DB::table('mon_promotion_slots')->whereIn('promotion_id', $promos)->delete();
        }
        DB::table('company_grants')->whereIn('finance_item_id', $ids)->whereIn('origin', ['subscription', 'bundle'])
            ->whereNull('revoked_at')->update(['revoked_at' => $now]);
        DB::table('listing_publication_grants')->whereIn('finance_item_id', $ids)->whereIn('purpose', ['publication', 'renewal'])
            ->whereNull('consumed_at')->whereNull('revoked_at')->update(['revoked_at' => $now]);
        $leads = DB::table('lead_grants')->whereIn('finance_item_id', $ids)->where('component_slot', '>', 0)
            ->where('expires_at', '>', $now)->lockForUpdate()->get();
        foreach ($leads as $grant) {
            DB::table('lead_grants')->where('id', $grant->id)->update(['available' => 0,
                'expires_at' => DB::raw('GREATEST(UTC_TIMESTAMP(6), starts_at + INTERVAL 1 MICROSECOND)')]);
            DB::table('lead_ledger')->insertOrIgnore(['company_id' => $grant->company_id, 'grant_id' => $grant->id,
                'actor_id' => $order->user_id, 'entry_key' => 'finance:revoked:'.$grant->id, 'kind' => 'correction',
                'units' => -$grant->available, 'created_at' => $now]);
        }
        $referral = DB::table('mon_referrals')->where('order_id', $order->id)->lockForUpdate()->first();
        if ($referral) {
            DB::table('mon_referrals')->where('invitee_id', $referral->invitee_id)->update(['revoked_at' => $now]);
            if ($referral->reward_credit_id) {
                DB::table('mon_credits')->where('id', $referral->reward_credit_id)->update(['revoked_at' => $now, 'remaining' => 0]);
            }
        }
        Monetization::audit('order.revoked', null, $order->id, ['at' => Carbon::now()->toIso8601String()]);
    }
}
