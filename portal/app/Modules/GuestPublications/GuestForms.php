<?php

namespace App\Modules\GuestPublications;

use App\Modules\Security\AbuseSignals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class GuestForms
{
    public static function email(Request $request, bool $terms = false): string
    {
        if ($request->filled('website')) {
            app(AbuseSignals::class)->observe('guest-trap', (string) $request->ip());
            abort(422, 'Sprawdź formularz i spróbuj ponownie.');
        }
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            ...($terms ? ['terms' => ['required', Rule::in([GuestSettings::TERMS])]] : []),
        ]);
        $email = mb_strtolower(trim($data['email']));
        abort_unless(RateLimiter::attempt('guest-mail:'.GuestOwner::digest($email), (int) GuestSettings::get()['mail_per_hour'], static fn () => true, 3600), 429);

        return $email;
    }
}
