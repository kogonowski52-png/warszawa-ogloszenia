<?php

namespace App\Modules\Identity;

use App\Modules\Security\AbuseSignals;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthenticationController
{
    // Match the work required for an actual password check.
    private const NO_ACCOUNT_HASH = '$2y$12$wMH78Lgft6RkTcF5O4ifnetiDwXtX5j81CnsPTd/PoYHrc2.Ik15m';

    public function __construct(private AccountSessions $sessions, private AccountTokens $tokens) {}

    public function login(Request $request): View|RedirectResponse
    {
        return $request->user() ? to_route('account') : view('identity.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:254'], 'password' => ['required', 'string', 'max:128']]);
        $user = User::query()->where('email', Registration::email($data['email']))->first();
        $correct = Hash::check($data['password'], $user->password ?? self::NO_ACCOUNT_HASH);
        if (! $correct || ! $user?->password || ! $user->isAvailable()) {
            throw ValidationException::withMessages(['email' => 'Sprawdź dane logowania lub skorzystaj z odzyskiwania dostępu.']);
        }

        return $this->sessions->afterPrimary($request, $user, $request->boolean('remember'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->sessions->end($request);

        return to_route('login')->with('notice', 'Sesja została zakończona.');
    }

    public function registerForm(Request $request): View
    {
        abort_unless(Registration::available(), 404);

        return view('identity.register', ['google' => $this->pendingGoogle($request)]);
    }

    public function register(Request $request, Registration $registration, AbuseSignals $signals): RedirectResponse
    {
        abort_unless(Registration::available(), 404);
        $google = $this->pendingGoogle($request);
        $ip = (string) $request->ip();
        $signals->observe('register-volume', $ip);
        if ($request->filled('website')) {
            $signals->observe('register-trap', $ip);
        }
        $data = $registration->validate($request, $google !== null);
        $user = $registration->create($data, $google);
        if ($user === null) {
            $signals->observe('register-duplicate', Registration::email($google['email'] ?? $data['email']));
        } elseif ($google === null) {
            $signals->observe('register-pending', $ip);
        }
        $request->session()->forget('identity.google_registration');

        if ($user !== null && $google !== null) {
            AccountTokens::notify($user->email, 'Witaj w '.config('app.name'), 'Twoje konto jest aktywne.');

            return $this->sessions->authenticated($request, $user);
        }
        if ($user !== null) {
            $this->tokens->issue($user, 'aktywacja');
        }

        return to_route('email.notice')->with('notice', 'Jeśli rejestracja była możliwa, wysłaliśmy instrukcję aktywacji.');
    }

    public function emailNotice(): View
    {
        return view('identity.email-notice');
    }

    public function resend(Request $request): RedirectResponse
    {
        $this->sendByEmail($request, 'aktywacja');

        return to_route('email.notice')->with('notice', 'Jeśli adres wymaga potwierdzenia, wysłaliśmy nową wiadomość.');
    }

    public function forgotForm(): View
    {
        return view('identity.forgot');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $this->sendByEmail($request, 'odzyskanie');

        return to_route('password.request')->with('notice', 'Jeśli adres pozwala odzyskać konto, wysłaliśmy wiadomość z instrukcją.');
    }

    public function showToken(string $purpose, string $publicId): View
    {
        return view('identity.token', compact('purpose', 'publicId'));
    }

    public function useToken(Request $request, string $purpose, string $publicId): RedirectResponse
    {
        $rules = ['token' => ['required', 'string', 'regex:/\A[a-zA-Z0-9]{48}\z/D']];
        if ($purpose === 'odzyskanie') {
            $rules['password'] = Registration::passwordRules();
        }
        $data = $request->validate($rules);
        $tokenUsed = $this->tokens->consume($publicId, $purpose, $data['token'], function (User $user, ?string $email) use ($purpose, $data): void {
            if ($purpose === 'aktywacja') {
                $user->forceFill(['email_verified_at' => now()])->save();
                AccountTokens::notify($user->email, 'Witaj w '.config('app.name'), 'Twój adres e-mail jest potwierdzony. Możesz korzystać z konta.');
                AccountAudit::record('email.verified', $user, $user);

                return;
            }

            if ($purpose === 'odzyskanie') {
                $user->password = $data['password'];
                $this->sessions->revoke($user);
                AccountTokens::notify($user->email, 'Hasło zostało zmienione', 'Jeżeli to nie Ty, skontaktuj się z administracją portalu.');
                AccountAudit::record('password.reset', $user, $user);

                return;
            }

            if ($email === null || User::query()->where('email', $email)->whereKeyNot($user->id)->exists()) {
                throw ValidationException::withMessages(['token' => 'Nie udało się potwierdzić nowego adresu. Wróć do ustawień konta.']);
            }
            $oldEmail = $user->email;
            $user->forceFill(['email' => $email, 'email_verified_at' => now()]);
            try {
                $this->sessions->revoke($user);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['token' => 'Nie udało się potwierdzić nowego adresu. Wróć do ustawień konta.']);
            }
            DB::table('account_tokens')->where('user_id', $user->id)->where('purpose', '<>', 'zmiana-email')->delete();
            AccountTokens::notify($oldEmail, 'Adres do logowania został zmieniony', 'Jeżeli to nie Ty, skontaktuj się z administracją portalu.');
            AccountTokens::notify($email, 'Nowy adres został potwierdzony', 'Możesz zalogować się przy użyciu tego adresu.');
            AccountAudit::record('email.changed', $user, $user);
        });

        if (! $tokenUsed) {
            if ($purpose === 'aktywacja') {
                $subject = User::query()->where('public_id', $publicId)->whereNull('email_verified_at')->value('id');
                app(AbuseSignals::class)->observe('verification-failure', $publicId, $subject);
            }

            return back()->withErrors(['token' => 'Link jest nieważny, wygasł lub został wcześniej użyty. Zamów nową wiadomość.']);
        }

        if ($purpose === 'aktywacja' && $request->user() instanceof User && $request->user()->public_id === $publicId) {
            return $this->sessions->returnToRequested($request)->with('notice', 'Adres e-mail został potwierdzony.');
        }

        return to_route('login')->with('notice', 'Zmiana została zapisana. Zaloguj się do konta.');
    }

    private function sendByEmail(Request $request, string $purpose): void
    {
        $address = $request->validate(['email' => ['required', 'email:rfc', 'max:254']])['email'];
        $user = User::query()->where('email', Registration::email($address))->first();
        if ($user instanceof User && $user->isAvailable() && ($purpose !== 'aktywacja' || ! $user->email_verified_at)) {
            $this->tokens->issue($user, $purpose);
        }
    }

    private function pendingGoogle(Request $request): ?array
    {
        $pending = $request->session()->get('identity.google_registration');

        return is_array($pending) && $pending['until'] >= now()->timestamp && GoogleController::enabled() ? $pending : null;
    }
}
