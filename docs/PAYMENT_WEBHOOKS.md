# Powiadomienia Przelewy24 i PayU

Przez HTTPS operator wywołuje `POST /ogloszenia/platnosci/powiadomienia/przelewy24`, `/przelewy24/zwrot` lub `/payu`. Limit ciała JSON wynosi 16 KiB. Wyjątki CSRF i sesji są przypisane wyłącznie do tych tras. Odpowiedź `200` oznacza trwały zapis uwierzytelnionego powiadomienia lub znany duplikat. Błędne uwierzytelnienie daje `400`, sprzeczność ze stanem zamówienia `409`, przekroczenie limitu `413`, a niewłaściwy typ `415`.

Podpis SHA-384 w Przelewy24 jest liczony z pól konkretnego rodzaju powiadomienia i CRC. PayU podpisuje surowe bajty JSON zgodnie z kontraktem OpenPayU. Aplikacja porównuje sygnatury w stałym czasie, sprawdza właściciela transakcji w trybie i u operatora, kwotę i walutę. Weryfikacja u operatora odbywa się po zapisaniu zdarzenia i poza blokadą zamówienia. Wiadomość o zwrocie P24 rozlicza tylko znany zwrot o pasującym identyfikatorze i kwocie.

Zapis identyfikatora oraz skrótu z danych powiadomienia ogranicza powtórzenia. Kolejne zdarzenia mogą przyjść w innej kolejności. Późne wpłaty i nieznane identyfikatory otwierają sprawę w uzgodnieniach. Terminy dostarczeń i znaczenie odpowiedzi należy potwierdzić w sandbox na właściwym stanowisku.

[Adapter Przelewy24](PRZELEWY24.md) · [Adapter PayU](PAYU.md)
