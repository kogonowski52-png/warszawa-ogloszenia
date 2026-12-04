<?php

namespace App\Modules\Monetization;

use App\Modules\Finance\Finance;
use Illuminate\Support\Facades\DB;

final class Monetization
{
    public const PERMISSIONS = ['settings', 'promotions', 'entitlements', 'reports', 'rebuild'];

    public static function settings(): array
    {
        return once(static fn (): array => Finance::decode((string) DB::table('mon_settings')->where('id', 1)->value('options')));
    }

    public static function audit(string $action, ?int $actor = null, ?int $entity = null, array $details = []): void
    {
        DB::table('mon_audit')->insert(['action' => $action, 'actor_id' => $actor, 'entity_id' => $entity,
            'details' => Finance::json($details), 'created_at' => now()]);
    }
}
