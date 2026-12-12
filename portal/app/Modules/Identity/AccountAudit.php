<?php

namespace App\Modules\Identity;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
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
            'notifications.preferences' => 'Preferencje powiadomień',
            'admin.messages.list' => 'Lista zgłoszeń komunikacji',
            'admin.messages.evidence' => 'Odczyt zgłoszonej komunikacji',
            'admin.messages.resolved' => 'Rozstrzygnięcie zgłoszenia komunikacji',
            'admin.communications.monitor' => 'Odczyt statystyk komunikacji',
            'admin.communications.settings_read', 'admin.communications.settings' => 'Konfiguracja komunikacji',
            'admin.communications.template' => 'Ustawienia szablonu poczty',
            'admin.appearance.saved' => 'Zmiana wyglądu portalu',
            'admin.communications.announcements_read', 'admin.communications.announcement_draft', 'admin.communications.announcement_active', 'admin.communications.announcement_cancelled' => 'Komunikaty administracyjne',
            default => 'Zdarzenie konta',
        };
    }

    /** @param array<string, mixed> $details */
    public static function record(string $action, ?User $subject, ?User $actor = null, array $details = []): void
    {
        $event = DB::table('account_events')->insertGetId([
            'subject_id' => $subject?->id,
            'actor_id' => $actor?->id,
            'kind' => $action,
            'details' => $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'occurred_at' => now(),
        ]);
        $security = ['email.changed', 'email.change_requested', 'password.reset', 'password.changed', 'factor.enabled',
            'factor.disabled', 'factor.recovery_rotated', 'sessions.revoked', 'google.linked', 'google.disconnected',
            'admin.user.sessions', 'admin.user.roles', 'admin.user.permissions', 'admin.user.status'];
        if ($subject && in_array($action, $security, true)) {
            $hasAccountMail = ! str_starts_with($action, 'admin.');
            app(Notify::class)->record($subject->id, NotificationType::Security, 'security:'.$event, label: self::label($action), email: ! $hasAccountMail);
        }
    }
}
