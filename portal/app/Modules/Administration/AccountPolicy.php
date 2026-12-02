<?php

namespace App\Modules\Administration;

use App\Modules\Users\User;

final class AccountPolicy
{
    public const BUSINESS = ['prywatny', 'firma', 'reklamodawca'];

    public const DELEGABLE = ['users.read', 'users.private', 'users.status', 'users.sessions', 'admin.audit', 'admin.queue', 'admin.settings'];

    public function manage(User $actor, User $subject, string $ability): bool
    {
        return in_array($subject->status, ['active', 'suspended', 'blocked'], true)
            && $actor->id !== $subject->id && $actor->hasPermission($ability)
            && (! $subject->hasPermission('portal-admin') || $actor->isSuperadmin());
    }
}
