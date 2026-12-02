<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FactorController
{
    public function __construct(private Totp $totp, private AccountSessions $sessions) {}

    public function challenge(Request $request): View
    {
        abort_unless($this->challengeData($request) !== null, 404);

        return view('identity.challenge');
    }

    public function pass(Request $request): RedirectResponse
    {
        $challenge = $this->challengeData($request);
        if ($challenge === null) {
            return to_route('login')->with('notice', 'Zaloguj się ponownie.');
        }
        $code = $request->validate(['code' => ['required', 'string', 'max:24']])['code'];
        $user = DB::transaction(function () use ($challenge, $code): ?User {
            $user = User::query()->lockForUpdate()->find($challenge['user']);
            if (! $user instanceof User || ! $user->isAvailable() || $user->auth_version !== $challenge['version'] || ! $this->totp->verify($user, $code)) {
                return null;
            }
            AccountAudit::record('login.factor', $user, $user);

            return $user;
        });
        if ($user === null) {
            throw ValidationException::withMessages(['code' => 'Kod jest nieprawidłowy lub został użyty.']);
        }

        return $this->sessions->authenticated($request, $user, $challenge['remember'], true);
    }

    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->two_factor_secret, 403);
        $request->session()->put('identity.factor_setup', ['secret' => $this->totp->secret(), 'until' => now()->addMinutes(10)->timestamp]);

        return to_route('factor.setup');
    }

    public function setup(Request $request): View
    {
        $secret = $this->setupSecret($request);
        abort_unless($secret !== null, 404);

        return view('identity.factor-setup', ['secret' => $secret, 'qr' => $this->totp->qr($request->user()->email, $secret), 'action' => route('factor.enable')]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $secret = $this->setupSecret($request);
        abort_unless($secret !== null, 404);
        $code = $request->validate(['code' => ['required', 'string', 'digits:6']])['code'];
        $step = $this->totp->step($secret, $code);
        if ($step === null) {
            throw ValidationException::withMessages(['code' => 'Podaj aktualny kod z aplikacji uwierzytelniającej.']);
        }

        [$user, $codes] = DB::transaction(function () use ($request, $secret, $step): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless(! $user->two_factor_secret && $user->isAvailable() && $user->auth_version === $request->user()->auth_version, 403);
            $user->forceFill(['two_factor_secret' => $secret, 'two_factor_last_step' => $step]);
            $this->sessions->revoke($user, $request->session()->getId());
            $codes = $this->totp->rotateRecoveryCodes($user);
            AccountAudit::record('factor.enabled', $user, $user);
            AccountTokens::notify($user->email, 'Włączono weryfikację dwuetapową', 'W ustawieniach konta możesz sprawdzić aktywne sesje.');

            return [$user, $codes];
        });

        $request->session()->forget('identity.factor_setup');
        $this->sessions->stamp($request, $user, true);
        $request->session()->regenerate(true);

        return to_route('security.index')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        return $this->changeRecovery($request, true);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        return $this->changeRecovery($request, false);
    }

    private function changeRecovery(Request $request, bool $disable): RedirectResponse
    {
        [$user, $codes] = DB::transaction(function () use ($request, $disable): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->two_factor_secret && $request->session()->get('identity.factor')
                && $user->isAvailable() && $user->auth_version === $request->user()->auth_version, 403);
            abort_if($disable && $user->hasPermission('portal-admin'), 403);
            $codes = [];
            if ($disable) {
                $user->forceFill(['two_factor_secret' => null, 'two_factor_last_step' => 0]);
                DB::table('recovery_codes')->where('user_id', $user->id)->delete();
            } else {
                $codes = $this->totp->rotateRecoveryCodes($user);
            }
            $this->sessions->revoke($user, $request->session()->getId());
            AccountAudit::record($disable ? 'factor.disabled' : 'factor.recovery_rotated', $user, $user);
            AccountTokens::notify($user->email, $disable ? 'Wyłączono weryfikację dwuetapową' : 'Zmieniono kody odzyskiwania', 'Jeżeli to nie Ty, skontaktuj się z administracją portalu.');

            return [$user, $codes];
        });
        $this->sessions->stamp($request, $user, ! $disable);

        return to_route('security.index')->with('recovery_codes', $codes)->with('notice', 'Zapisano ustawienia weryfikacji dwuetapowej.');
    }

    private function challengeData(Request $request): ?array
    {
        $data = $request->session()->get('identity.challenge');

        return is_array($data) && $data['until'] >= now()->timestamp ? $data : null;
    }

    private function setupSecret(Request $request): ?string
    {
        $data = $request->session()->get('identity.factor_setup');

        return is_array($data) && $data['until'] >= now()->timestamp ? $data['secret'] : null;
    }
}
