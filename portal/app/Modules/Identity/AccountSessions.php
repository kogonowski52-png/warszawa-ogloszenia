<?php

namespace App\Modules\Identity;

use App\Modules\Listings\ListingInteractions;
use App\Modules\Users\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AccountSessions
{
    public function authenticated(Request $request, User $user, bool $remember = false, bool $factor = false): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerateToken();
        $request->session()->forget('identity.challenge');
        $this->stamp($request, $user, $factor);
        $request->session()->forget(['identity.confirmed', 'identity.admin_last']);
        AccountAudit::record('login.success', $user, $user);
        if ($user->email_verified_at) {
            ListingInteractions::mergeGuest($request, $user);
        }
        if (! $user->email_verified_at) {
            return to_route('email.notice');
        }

        return $this->returnToRequested($request);
    }

    public function challenge(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        $request->session()->regenerate(true);
        $request->session()->put('identity.challenge', [
            'user' => $user->id, 'version' => $user->auth_version, 'remember' => $remember, 'until' => now()->addMinutes(5)->timestamp,
        ]);

        return to_route('factor.challenge');
    }

    public function afterPrimary(Request $request, User $user, bool $remember): RedirectResponse
    {
        return $user->two_factor_secret
            ? $this->challenge($request, $user, $remember)
            : $this->authenticated($request, $user, $remember);
    }

    public function stamp(Request $request, User $user, bool $factor = false): void
    {
        $request->session()->put(['identity.version' => $user->auth_version, 'identity.factor' => $factor]);
    }

    public function returnToRequested(Request $request): RedirectResponse
    {
        $target = $request->session()->pull('url.intended');
        $root = rtrim($request->root(), '/');
        if (is_string($target) && ($target === $root || str_starts_with($target, $root.'/')) && ! preg_match('/[\\\\\x00-\x20]/', $target)) {
            return redirect()->to($target);
        }

        return to_route('account');
    }

    public function revoke(User $user, ?string $keepSession = null): void
    {
        $user->auth_version++;
        $user->remember_token = Str::random(60);
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->when($keepSession, fn ($query) => $query->where('id', '<>', $keepSession))->delete();
    }

    public function end(Request $request): void
    {
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
