<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use GuzzleHttp\Client;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;

final class GoogleController
{
    public function __construct(private AccountSessions $sessions) {}

    public static function enabled(): bool
    {
        return config('accounts.google_enabled')
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && str_starts_with((string) config('services.google.redirect'), 'https://');
    }

    public function start(Request $request): RedirectResponse
    {
        abort_if($request->user() !== null, 403);

        return $this->redirectToGoogle($request, 'login');
    }

    public function link(Request $request): RedirectResponse
    {
        return $this->redirectToGoogle($request, 'link');
    }

    public function confirm(Request $request): RedirectResponse
    {
        return $this->redirectToGoogle($request, 'confirm');
    }

    private function redirectToGoogle(Request $request, string $purpose): RedirectResponse
    {
        abort_unless(self::enabled() && $request->isSecure(), 404);
        $request->session()->put('identity.google', [
            'purpose' => $purpose, 'user' => $request->user()?->id,
            'version' => $request->user()?->auth_version, 'until' => now()->addMinutes(5)->timestamp,
        ]);

        return $this->driver()->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled() && $request->isSecure(), 404);
        $intent = $request->session()->pull('identity.google');
        $user = $request->user();
        if (! is_array($intent) || $intent['until'] < now()->timestamp || $intent['user'] !== $user?->id
            || $intent['version'] !== $user?->auth_version || $request->filled('error')) {
            return $this->failed($request);
        }

        try {
            $google = $this->driver()->user();
        } catch (\Exception) {
            // Provider failures can contain a raw authorization code or access token.
            return $this->failed($request);
        }

        if (! $google instanceof GoogleUser) {
            return $this->failed($request);
        }
        $subject = (string) $google->getId();
        $email = Registration::email((string) $google->getEmail());
        if (! in_array($google->getRaw()['email_verified'] ?? false, [true, 'true', 1], true)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || ! preg_match('/\A[0-9A-Za-z_-]{1,100}\z/D', $subject)) {
            return $this->failed($request);
        }

        $connection = DB::table('oauth_identities')->where(['provider' => 'google', 'subject' => $subject])->first();
        if ($intent['purpose'] === 'confirm') {
            if ($user && $connection !== null && (int) $connection->user_id === $user->id) {
                $request->session()->put('identity.confirmed', now()->timestamp);

                return to_route($request->session()->pull('security.return', 'security.index'));
            }

            return $this->failed($request);
        }

        if ($intent['purpose'] === 'link') {
            if (! $user || $user->email !== $email || $connection !== null) {
                return $this->failed($request);
            }
            try {
                DB::transaction(function () use ($user, $subject): void {
                    $current = User::query()->lockForUpdate()->findOrFail($user->id);
                    abort_unless($current->isAvailable() && $current->auth_version === $user->auth_version, 403);
                    DB::table('oauth_identities')->insert(['user_id' => $current->id, 'provider' => 'google', 'subject' => $subject, 'connected_at' => now()]);
                    AccountAudit::record('google.linked', $current, $current);
                    AccountTokens::notify($current->email, 'Powiązano konto Google', 'Sprawdź powiązane konta w ustawieniach bezpieczeństwa.');
                });
            } catch (UniqueConstraintViolationException) {
                return $this->failed($request);
            }

            return to_route('security.index')->with('notice', 'Powiązano konto Google.');
        }

        if ($connection !== null) {
            $account = User::query()->find($connection->user_id);
            if ($account instanceof User && $account->isAvailable()) {
                return $this->sessions->afterPrimary($request, $account, false);
            }

            return $this->failed($request);
        }

        if (! Registration::available() || User::query()->where('email', $email)->exists()) {
            return $this->failed($request);
        }
        $request->session()->put('identity.google_registration', [
            'subject' => $subject, 'email' => $email, 'name' => mb_substr((string) $google->getName(), 0, 120), 'until' => now()->addMinutes(10)->timestamp,
        ]);

        return to_route('register');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->password && $user->isAvailable() && $user->auth_version === $request->user()->auth_version, 403);
            if (DB::table('oauth_identities')->where(['user_id' => $user->id, 'provider' => 'google'])->delete() === 1) {
                $this->sessions->revoke($user, $request->session()->getId());
                AccountAudit::record('google.disconnected', $user, $user);
                AccountTokens::notify($user->email, 'Odłączono konto Google', 'Jeżeli to nie Ty, skontaktuj się z administracją portalu.');
            }

            return $user;
        });
        $this->sessions->stamp($request, $user, $request->session()->get('identity.factor') === true);

        return to_route('security.index')->with('notice', 'Odłączono konto Google.');
    }

    private function driver(): GoogleProvider
    {
        $driver = Socialite::driver('google');
        if (! $driver instanceof GoogleProvider) {
            throw new \RuntimeException('Nieprawidłowy dostawca logowania Google.');
        }

        return $driver->setHttpClient(new Client(['timeout' => 6, 'connect_timeout' => 3]))->enablePKCE();
    }

    private function failed(Request $request): RedirectResponse
    {
        $request->session()->forget(['state', 'code_verifier']);

        return to_route($request->user() ? 'security.index' : 'login')
            ->withErrors(['google' => 'Nie udało się dokończyć logowania Google. Do istniejącego konta dodasz Google w ustawieniach bezpieczeństwa.']);
    }
}
