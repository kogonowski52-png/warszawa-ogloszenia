# Przelewy24 REST v1

Adapter używa HTTPS `sandbox.przelewy24.pl` lub `secure.przelewy24.pl` oraz uwierzytelnienia tym samym trybem. Konfiguracja obejmuje oddzielne ID sprzedawcy, stanowisko, klucz REST i CRC. Udostępniony checkout znajduje się pod `/trnRequest/{token}`.

| Operacja | Kontrakt |
|---|---|
| Rejestracja | `POST /api/v1/transaction/register`. Podpis SHA-384 dla JSON `sessionId,merchantId,amount,currency,crc`. |
| Odczyt | `GET /api/v1/transaction/by/sessionId/{sessionId}`. Porównanie sesji, identyfikatora operatora, kwoty i waluty. |
| Weryfikacja | `PUT /api/v1/transaction/verify`. Podpis SHA-384 dla `sessionId,orderId,amount,currency,crc`. Zaksięgowana wpłata wynika z potwierdzonej odpowiedzi operatora. |
| Zwrot | `POST /api/v1/transaction/refund` z trwałym `requestId` i `refundsUuid`. Wykonanie zgłasza podpisany callback zwrotu. |

Dostęp do oficjalnej strony dokumentacji sprawdzony 4 grudnia 2026 zwrócił `CONNECT 403`. Pola porównano z niezależnym projektem w commicie `3a6f1186` z 4 listopada 2026 i sprawdzono na kontrolowanych odpowiedziach HTTP. Faktyczna konfiguracja sprzedawcy, dostępne metody, odpowiedzi statusów spornych, rozliczenie dopłat operatora i uzgodnienia pozostają do potwierdzenia w sandbox.

[Oficjalna dokumentacja](https://developers.przelewy24.pl/) · [Źródło pomocnicze](https://github.com/Beziworld/laravel-przelewy24/tree/3a6f1186eb2f3e1fa2eb31f6fceca7aa2bdbc0a5)
