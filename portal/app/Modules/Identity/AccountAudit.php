<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class AccountAudit
{
    public static function label(string $kind): string
    {
        return match ($kind) {
            'registration' => 'Rejestracja',
            'login.success' => 'Udane logowanie',
            'login.factor' => 'Potwierdzenie drugiego składnika',
            'administrator.installed' => 'Inicjalizacja administracji',
            'email.verified', 'email.changed', 'email.change_requested' => 'Weryfikacja lub zmiana e-maila',
            'password.reset', 'password.changed' => 'Zmiana hasła',
            'factor.enabled', 'factor.disabled', 'factor.recovery_rotated' => 'Zmiana ustawień 2FA',
            'sessions.revoked', 'admin.user.sessions' => 'Unieważnienie sesji',
            'google.linked', 'google.disconnected' => 'Zmiana powiązań Google',
            'account.exported' => 'Eksport danych',
            'account.closed' => 'Zamknięcie konta',
            'admin.users.list' => 'Odczyt listy kont',
            'admin.users.view' => 'Odczyt konta',
            'admin.user.status' => 'Zmiana statusu',
            'admin.user.roles' => 'Zmiana ról',
            'admin.user.permissions' => 'Zmiana uprawnień',
            default => 'Zdarzenie konta',
        };
    }

    /** @param array<string, mixed> $details */
    public static function record(string $action, ?User $subject, ?User $actor = null, array $details = []): void
    {
        DB::table('account_events')->insert([
            'subject_id' => $subject?->id,
            'actor_id' => $actor?->id,
            'kind' => $action,
            'details' => $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'occurred_at' => now(),
        ]);
    }
}
