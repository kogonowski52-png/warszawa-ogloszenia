<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class FirstAdministratorController
{
    public function __construct(private Totp $totp, private AccountSessions $sessions, private AccountTokens $tokens) {}

    public function form(Request $request): View
    {
        $this->secretHash($request);

        return view('identity.first-admin');
    }

    public function begin(Request $request): RedirectResponse
    {
        $hash = $this->secretHash($request);
        $input = $request->validate([
            'secret' => ['required', 'string', 'min:32', 'max:128'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => Registration::passwordRules(),
        ]);
        if (! hash_equals($hash, hash('sha256', $input['secret']))) {
            throw ValidationException::withMessages(['secret' => 'Sekret instalacyjny jest nieprawidłowy.']);
        }

        $request->session()->regenerate(true);
        $request->session()->put('identity.installation', [
            'name' => $input['name'], 'email' => Registration::email($input['email']), 'password' => Hash::make($input['password']),
            'totp' => $this->totp->secret(), 'until' => now()->addMinutes(10)->timestamp, 'hash' => $hash,
        ]);

        return to_route('installation.factor');
    }

    public function enroll(Request $request): View
    {
        $data = $this->pending($request);

        return view('identity.factor-setup', ['secret' => $data['totp'], 'qr' => $this->totp->qr($data['email'], $data['totp']), 'action' => route('installation.complete')]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $data = $this->pending($request);
        $code = $request->validate(['code' => ['required', 'string', 'digits:6']])['code'];
        $step = $this->totp->step($data['totp'], $code);
        if ($step === null) {
            throw ValidationException::withMessages(['code' => 'Podaj aktualny kod z aplikacji uwierzytelniającej.']);
        }

        try {
            [$user, $codes] = DB::transaction(function () use ($data, $step): array {
                $state = DB::table('identity_installations')->lockForUpdate()->find(1);
                $role = Role::query()->where('slug', 'superadministrator')->lockForUpdate()->firstOrFail();
                abort_if(! is_object($state) || $state->completed_at !== null || DB::table('role_user')->where('role_id', $role->id)->exists(), 404);
                $user = User::forceCreate([
                    'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
                    'two_factor_secret' => $data['totp'], 'two_factor_last_step' => $step,
                ]);
                $user->roles()->attach($role);
                DB::table('identity_installations')->where('id', 1)->update(['completed_at' => now(), 'user_id' => $user->id]);
                AccountAudit::record('administrator.installed', $user, $user);

                return [$user, $this->totp->rotateRecoveryCodes($user)];
            });
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget('identity.installation');

            return to_route('installation.admin')->withErrors(['email' => 'Nie można użyć tego adresu w procedurze instalacji.']);
        }

        $request->session()->forget('identity.installation');
        $file = (string) config('accounts.installation_file');
        if (is_writable(dirname($file))) {
            @unlink($file);
        }
        $this->tokens->issue($user, 'aktywacja');

        return $this->sessions->authenticated($request, $user, factor: true)->with('recovery_codes', $codes);
    }

    private function secretHash(Request $request): string
    {
        $file = (string) config('accounts.installation_file');
        abort_unless($request->isSecure() && ! $request->user() && is_readable($file), 404);
        $hash = trim((string) file_get_contents($file, false, null, 0, 128));
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/D', $hash)
            && DB::table('identity_installations')->where('id', 1)->whereNull('completed_at')->exists(), 404);

        return $hash;
    }

    private function pending(Request $request): array
    {
        $hash = $this->secretHash($request);
        $data = $request->session()->get('identity.installation');
        abort_unless(is_array($data) && $data['until'] >= now()->timestamp && hash_equals($hash, $data['hash']), 404);

        return $data;
    }
}
