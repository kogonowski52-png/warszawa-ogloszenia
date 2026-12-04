<?php

namespace App\Modules\Companies;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CompanyPlans
{
    /** @return array{code:string,label:string,monthly_grosze:int,rules:array<string,mixed>} */
    public static function active(int $company): array
    {
        $now = now();
        $plan = DB::table('company_grants as g')->join('company_tiers as p', 'p.code', '=', 'g.tier')->where('g.company_id', $company)
            ->whereNull('g.revoked_at')->where('g.starts_at', '<=', $now)->where('g.ends_at', '>', $now)
            ->orderByDesc('g.starts_at')->orderByDesc('g.id')->first(['p.code', 'p.label', 'p.monthly_grosze', 'p.rules', 'g.rules_snapshot']);
        $plan ??= DB::table('company_tiers')->where('code', 'free')->first();

        return ['code' => $plan->code, 'label' => $plan->label, 'monthly_grosze' => (int) $plan->monthly_grosze,
            'rules' => CompanyData::decode($plan->rules_snapshot ?? $plan->rules)];
    }

    public static function limit(int $company, string $key): int
    {
        return (int) (self::active($company)['rules'][$key] ?? 0);
    }

    public static function apply(stdClass $site, User $actor, string $tier, string $reason, int $days): void
    {
        $now = now();
        DB::table('company_grants')->where('company_id', $site->id)->whereNull('revoked_at')->where('origin', 'manual')->whereNull('finance_item_id')->update(['revoked_at' => $now]);
        if ($tier !== 'free') {
            DB::table('company_grants')->insert(['company_id' => $site->id, 'tier' => $tier, 'actor_id' => $actor->id, 'reason' => $reason,
                'starts_at' => $now, 'ends_at' => $now->copy()->addDays($days)]);
        }
        CompanyData::audit($site->id, $actor, 'grant', ['tier' => $tier, 'days' => $days, 'reason' => $reason]);
    }
}
