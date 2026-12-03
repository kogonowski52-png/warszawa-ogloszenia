<?php

namespace App\Modules\Messaging;

use Illuminate\Support\Str;

final class MessageRisk
{
    public static function warning(string $body): bool
    {
        $plain = Str::lower(Str::ascii($body, 'pl'));
        $link = preg_match('~(?:https?://|www\.|\b[a-z0-9][a-z0-9-]*\.(?:pl|com|net|org|io|co|me|app)\b)~i', $plain);
        $financial = preg_match('/\b(?:cvv|cvc|pin karty|numer karty|dane karty|kod sms|kod blik|haslo do banku)\b/', $plain);
        $operator = preg_match('/\b(?:administracja|moderator|obsluga portalu|potwierdz platnosc|zweryfikuj konto|odbierz pieniadze)\b/', $plain);

        return $financial === 1 || ($link === 1 && $operator === 1) || preg_match('~\b(?:bit\.ly|tinyurl\.com|t\.co)\b~i', $plain) === 1;
    }
}
