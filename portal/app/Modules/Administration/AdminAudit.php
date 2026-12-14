<?php

namespace App\Modules\Administration;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AdminAudit
{
    /** @param array<string, bool|int|string|null> $fields */
    public static function record(User $actor, string $operation, string $object, string $key, array $fields, ?string $reason = null, ?string $correlation = null): void
    {
        DB::table('admin_audit_events')->insert([
            'correlation' => $correlation ?? (string) Str::ulid(),
            'actor_id' => $actor->id,
            'operation' => $operation,
            'object_type' => $object,
            'object_key' => $key,
            'fields' => json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'reason' => $reason,
            'result' => 'success',
            'occurred_at' => now(),
        ]);
    }
}
