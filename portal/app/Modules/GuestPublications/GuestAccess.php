<?php

namespace App\Modules\GuestPublications;

use App\Modules\Identity\AccountTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class GuestAccess
{
    public const GENERIC = 'Jeśli możemy udostępnić publikacje pod tym adresem, otrzymasz e-mail z dalszymi krokami.';

    public static function address(string $email): GuestOwner
    {
        $email = mb_strtolower(trim($email));

        return GuestOwner::query()->whereNull('claimed_at')->firstOrCreate(
            ['email_digest' => GuestOwner::digest($email)],
            ['email_cipher' => $email],
        );
    }

    public static function table(string $scope): string
    {
        return match (explode(':', $scope, 2)[0]) {
            'listing' => 'listings',
            'request' => 'service_requests',
            default => abort(404),
        };
    }

    public static function resource(string $scope, int $owner, bool $lock = false): ?stdClass
    {
        [, $id] = explode(':', $scope, 2);

        return DB::table(self::table($scope))->where(['id' => (int) $id, 'guest_owner_id' => $owner])
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    public static function rememberDraft(Request $request, GuestOwner $owner, string $scope): void
    {
        $drafts = $request->session()->get('guest_publication_drafts', []);
        $drafts[$scope] = ['owner' => $owner->id, 'version' => $owner->access_version, 'until' => now()->addHours(24)->timestamp];
        $request->session()->put('guest_publication_drafts', array_slice($drafts, -10, preserve_keys: true));
    }

    public static function permits(Request $request, GuestOwner $owner, string $scope): bool
    {
        $session = $request->session()->get('guest_publication_access');

        return (self::valid($session, $owner) && in_array($session['scope'], [$scope, 'mailbox'], true))
            || self::valid($request->session()->get('guest_publication_mailbox'), $owner);
    }

    public static function actor(Request $request, string $scope, int $ownerId, bool $verified, bool $allowDraft = false): GuestOwner
    {
        $owner = GuestOwner::query()->findOrFail($ownerId);
        abort_unless($owner->isAvailable(), 404);
        if ($verified && $owner->email_verified_at !== null && self::permits($request, $owner, $scope)) {
            return $owner;
        }
        $draft = $request->session()->get('guest_publication_drafts', [])[$scope] ?? null;
        abort_unless(! $verified && $allowDraft && self::valid($draft, $owner), 404);

        return $owner;
    }

    public static function mailbox(Request $request): ?GuestOwner
    {
        $session = $request->session()->get('guest_publication_mailbox') ?? $request->session()->get('guest_publication_access');
        if (($session['scope'] ?? null) !== 'mailbox') {
            return null;
        }
        $owner = GuestOwner::query()->find($session['owner']);

        return $owner && $owner->isAvailable() && $owner->email_verified_at && self::valid($session, $owner) ? $owner : null;
    }

    public static function claimOwner(Request $request): GuestOwner
    {
        $session = $request->session()->get('guest_publication_claim');
        $user = $request->user();
        abort_unless($user && ($session['user'] ?? null) === $user->id && ($session['account_version'] ?? null) === $user->auth_version, 404);
        $owner = GuestOwner::query()->findOrFail($session['owner']);
        abort_unless(self::valid($session, $owner) && $owner->isAvailable() && $owner->email_verified_at !== null, 404);

        return $owner;
    }

    private static function valid(mixed $session, GuestOwner $owner): bool
    {
        return is_array($session) && ($session['owner'] ?? null) === $owner->id
            && ($session['version'] ?? null) === $owner->access_version && ($session['until'] ?? 0) > now()->timestamp;
    }

    public static function issue(GuestOwner $owner, string $purpose, string $scope, ?int $claimUser = null): void
    {
        DB::transaction(function () use ($owner, $purpose, $scope, $claimUser): void {
            $current = GuestOwner::query()->lockForUpdate()->findOrFail($owner->id);
            if (! $current->isAvailable() || $current->access_version !== $owner->access_version) {
                return;
            }
            if (in_array($purpose, ['verify', 'manage'], true)) {
                $resource = self::resource($scope, $current->id, true);
                if (! $resource || ($purpose === 'verify' ? $resource->guest_verified_at !== null : $resource->guest_verified_at === null)) {
                    return;
                }
            }
            if ($purpose !== 'verify' && $purpose !== 'contact' && $current->email_verified_at === null) {
                return;
            }
            $scopeTokens = DB::table('guest_publication_tokens')->where([
                'guest_owner_id' => $current->id, 'purpose' => $purpose, 'scope' => $scope,
            ]);
            if ((clone $scopeTokens)->where('created_at', '>=', now()->subMinutes(2))->exists()
                || DB::table('guest_publication_tokens')->where('guest_owner_id', $current->id)
                    ->where('created_at', '>=', now()->subHour())->count() >= (int) GuestSettings::get()['mail_per_hour']) {
                return;
            }
            // An untrusted recovery request leaves previously delivered recovery links usable.
            if ($purpose === 'verify' || $purpose === 'manage') {
                (clone $scopeTokens)->whereNull('closed_at')->update(['closed_at' => now()]);
            }
            $token = Str::random(48);
            DB::table('guest_publication_tokens')->insert([
                'guest_owner_id' => $current->id, 'digest' => hash('sha256', $token),
                'purpose' => $purpose, 'scope' => $scope, 'claim_user_id' => $claimUser,
                'access_version' => $current->access_version, 'expires_at' => now()->addMinutes((int) GuestSettings::get()['link_minutes']),
                'created_at' => now(),
            ]);
            GuestOwner::audit($current->id, 'link.'.$purpose, $scope, $claimUser);
            $url = rtrim((string) config('app.url'), '/').route('guest.token', absolute: false).'#'.$token;
            AccountTokens::notify($current->email_cipher, match ($purpose) {
                'verify' => 'Potwierdź adres e-mail publikacji',
                'claim' => 'Potwierdź przeniesienie publikacji do konta',
                'contact' => 'Otwórz prywatną rozmowę',
                default => 'Otwórz panel publikacji bez konta',
            }, 'Otwórz stronę i potwierdź operację w portalu. Link jest jednorazowy.', $url, $token);
        }, 3);
    }

    /** The caller performs claim-specific checks before using the locked token. */
    public static function exchange(Request $request, string $code): stdClass
    {
        $digest = hash('sha256', $code);
        $ownerId = DB::table('guest_publication_tokens')->where('digest', $digest)->value('guest_owner_id');
        abort_unless($ownerId, 404);

        $result = DB::transaction(function () use ($request, $digest, $ownerId): stdClass {
            $owner = GuestOwner::query()->lockForUpdate()->findOrFail($ownerId);
            $token = DB::table('guest_publication_tokens')->where('digest', $digest)->lockForUpdate()->first();
            abort_unless($token && $owner->isAvailable() && $owner->access_version === (int) $token->access_version
                && $token->closed_at === null && $token->expires_at > now()->toDateTimeString(), 404);
            if (in_array($token->purpose, ['verify', 'manage'], true)) {
                $resource = self::resource($token->scope, $owner->id, true);
                abort_unless($resource !== null, 404);
                if ($token->purpose === 'verify') {
                    abort_unless($resource->guest_verified_at === null, 404);
                    $owner->forceFill(['email_verified_at' => $owner->email_verified_at ?? now()])->save();
                    DB::table(self::table($token->scope))->where('id', $resource->id)->update(['guest_verified_at' => now()]);
                } else {
                    abort_unless($resource->guest_verified_at !== null, 404);
                }
                $token->public_id = $resource->public_id;
            }
            if ($token->purpose === 'claim') {
                $account = $request->user();
                abort_unless($account && (int) $token->claim_user_id === $account->id && $account->isAvailable() && $account->email_verified_at, 403);
            }
            if ($token->purpose === 'contact') {
                $token->public_id = GuestConversations::confirm($owner, $token->scope);
            }
            DB::table('guest_publication_tokens')->where(['guest_owner_id' => $owner->id, 'purpose' => $token->purpose, 'scope' => $token->scope])
                ->whereNull('closed_at')->update(['closed_at' => now()]);
            GuestOwner::audit($owner->id, 'open.'.$token->purpose, $token->scope, $token->claim_user_id);

            return $token;
        }, 3);
        $request->session()->regenerate(true);
        $access = [
            'owner' => (int) $result->guest_owner_id, 'version' => (int) $result->access_version,
            'scope' => $result->scope, 'until' => now()->addHours(2)->timestamp,
        ];
        if ($result->purpose === 'claim') {
            $request->session()->put('guest_publication_claim', array_replace($access, [
                'user' => $request->user()->id, 'account_version' => $request->user()->auth_version,
                'until' => now()->addMinutes(15)->timestamp,
            ]));
        } elseif ($result->scope === 'mailbox') {
            $request->session()->put('guest_publication_mailbox', $access);
        } else {
            $request->session()->put('guest_publication_access', $access);
        }

        return $result;
    }
}
