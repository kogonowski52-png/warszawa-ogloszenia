<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Finance\Finance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;
use JsonException;

final class Privacy
{
    private const COOKIE = 'warszawa_uslugi_privacy';

    private const VERSION = 1;

    /** @return array{ads:?bool,measurement:?bool,analytics:?bool} */
    public static function choices(Request $request): array
    {
        $empty = ['ads' => null, 'measurement' => null, 'analytics' => null];
        $cookie = $request->cookie(self::COOKIE);
        if (! is_string($cookie)) {
            return $empty;
        }
        try {
            $value = Finance::decode($cookie);
        } catch (JsonException) {
            return $empty;
        }
        if (($value['version'] ?? null) !== self::VERSION) {
            return $empty;
        }

        foreach (array_keys($empty) as $key) {
            $empty[$key] = is_bool($value[$key] ?? null) ? $value[$key] : null;
        }

        return $empty;
    }

    public function show(Request $request): View
    {
        $settings = Settings::get();
        $cmp = Settings::mode($settings, $request, respectPreference: false) === 'live' ? Settings::cmpUrl($settings) : null;
        if ($cmp) {
            $request->attributes->set('adsense.cmp', $cmp);
        }

        return view('adsense.privacy', ['choices' => self::choices($request), 'cmp' => $cmp]);
    }

    public function save(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'choice' => 'required|in:save,reject',
            'ads' => 'sometimes|boolean', 'measurement' => 'sometimes|boolean', 'analytics' => 'sometimes|boolean',
        ]);
        $value = ['version' => self::VERSION, 'at' => now()->toIso8601String()];
        foreach (['ads', 'measurement', 'analytics'] as $key) {
            $value[$key] = $input['choice'] === 'save' && $request->boolean($key);
        }
        Cookie::queue(self::COOKIE, Finance::json($value), 180 * 24 * 60, config('session.path'), null, config('session.secure'), true, false, 'lax');

        return redirect()->route('privacy.center')->with('status', 'Zapisano ustawienia prywatności.')->with('privacy.changed', true);
    }
}
