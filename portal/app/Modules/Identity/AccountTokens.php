<?php

namespace App\Modules\Identity;

use App\Modules\Security\AbuseSignals;
use App\Modules\Users\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class AccountTokens
{
    public const PURPOSES = ['aktywacja', 'odzyskanie', 'zmiana-email'];

    public function issue(User $user, string $purpose, ?string $newEmail = null): void
    {
        $token = Str::random(48);
        [$subject, $body, $minutes] = match ($purpose) {
            'aktywacja' => ['Potwierdź adres e-mail', 'Potwierdź adres, aby uzyskać dostęp do swojego konta w '.config('app.name').'.', 1440],
            'odzyskanie' => ['Ustaw nowe hasło', 'Otrzymaliśmy prośbę o odzyskanie hasła. Link jest ważny 30 minut.', 30],
            'zmiana-email' => ['Potwierdź nowy adres e-mail', 'Potwierdź ten adres, aby stał się adresem do logowania. Link jest ważny 30 minut.', 30],
            default => throw new \InvalidArgumentException('Nieznane przeznaczenie kodu konta.'),
        };
        DB::transaction(function () use ($user, $purpose, $newEmail, $token, $minutes, $subject, $body): void {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! $current->isAvailable() || $current->email !== $user->email
                || ($purpose === 'aktywacja' && $current->email_verified_at)) {
                return;
            }
            DB::table('account_tokens')->updateOrInsert(
                ['user_id' => $user->id, 'purpose' => $purpose],
                ['digest' => hash('sha256', $token), 'private_value' => $newEmail === null ? null : Crypt::encryptString($newEmail), 'expires_at' => now()->addMinutes($minutes)],
            );
            $link = rtrim((string) config('app.url'), '/').route('tokens.show', ['purpose' => $purpose, 'publicId' => $user->public_id], absolute: false).'#'.$token;
            self::notify($newEmail ?? $user->email, $subject, $body, $link, $token);
        });
    }

    /** @param callable(User, ?string): void $apply */
    public function consume(string $publicId, string $purpose, string $secret, callable $apply): bool
    {
        return DB::transaction(function () use ($publicId, $purpose, $secret, $apply): bool {
            $user = User::query()->where('public_id', $publicId)->lockForUpdate()->first();
            if (! $user instanceof User || ! $user->isAvailable()) {
                return false;
            }
            $row = DB::table('account_tokens')->where('user_id', $user->id)->where('purpose', $purpose);
            $token = $row->lockForUpdate()->first();
            if ($token === null || $token->expires_at <= now()->format('Y-m-d H:i:s.u') || ! hash_equals($token->digest, hash('sha256', $secret))) {
                return false;
            }

            if ($purpose === 'aktywacja' && AbuseSignals::onHold($user->id)) {
                return false;
            }
            $apply($user, $token->private_value === null ? null : Crypt::decryptString($token->private_value));
            $row->delete();

            return true;
        });
    }

    public static function notify(string $recipient, string $subject, string $body, ?string $url = null, ?string $code = null): void
    {
        Mail::to($recipient)->queue(new AccountMail($subject, $body, $url, $code));
    }
}
