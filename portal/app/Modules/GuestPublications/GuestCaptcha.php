<?php

namespace App\Modules\GuestPublications;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class GuestCaptcha
{
    public const ORIGIN = 'https://challenges.cloudflare.com';

    public static function configured(): bool
    {
        return filled(config('guest-publications.turnstile_site_key')) && filled(config('guest-publications.turnstile_secret_key'));
    }

    public static function verify(Request $request, string $action): void
    {
        if (! GuestSettings::get()['captcha']) {
            return;
        }
        abort_unless(self::configured(), 503, 'Weryfikacja formularza jest chwilowo niedostępna.');
        $data = $request->validate(['cf-turnstile-response' => ['required', 'string', 'max:2048']]);
        try {
            $response = Http::asForm()->connectTimeout(2)->timeout(4)->withoutRedirecting()->post(self::ORIGIN.'/turnstile/v0/siteverify', [
                'secret' => config('guest-publications.turnstile_secret_key'),
                'response' => $data['cf-turnstile-response'],
            ]);
        } catch (ConnectionException) {
            abort(503, 'Weryfikacja formularza jest chwilowo niedostępna.');
        }
        if (! $response->successful() || $response->json('success') !== true || $response->json('action') !== $action
            || $response->json('hostname') !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
            throw ValidationException::withMessages(['captcha' => 'Odśwież formularz i ponownie potwierdź weryfikację.']);
        }
    }
}
