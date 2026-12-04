# Płatności za usługi portalu

Warszawa Usługi sprzedaje własne usługi, takie jak uprawnienie do publikacji, czasowy pakiet firmy i kredyty dostępu w giełdzie zleceń. Zapłata trafia na konto portalu u jego operatora. Rozliczenie wykonania zlecenia pozostaje między klientem a wykonawcą.

| Tryb | Dostęp i dane |
|---|---|
| `DISABLED` | Domyślny w ZIP i po czystym imporcie. Sklep i historia są dostępne, składanie zamówień i powiadomienia płatnicze zablokowane. |
| `SANDBOX` | Rzeczywiste środowiska testowe Przelewy24 i PayU. Wymaga prywatnych danych sandbox, wydzielonej bazy, HTTPS pod `/ogloszenia/` i środowiska aplikacji `local` lub `staging`. |
| `AUTOMATED_TEST` | Wyłącznie `APP_ENV=testing`, klucz testowy i testowa baza. Menu operatora i trasy są zarejestrowane tylko w tym środowisku. Przepływ daje ten sam zapis zamówienia i realizację MySQL. |
| `LIVE` | Wymaga produkcyjnego środowiska i właściwego adresu, zatwierdzonego profilu sprzedawcy, osobnej zgody na aktywację i danych produkcyjnego operatora. KSeF ma własną bramkę. |

Checkout przekazuje klienta na stronę operatora. BLIK, karty i przelewy zależą od aktywnych metod na stanowisku sprzedawcy. Portal zapisuje własny identyfikator, sprzedawcę operatora, środowisko, kwotę, walutę i zweryfikowany identyfikator operatora. Powrót kieruje do szczegółów zamówienia. Zadania w MySQL rejestrują transakcję, weryfikują wpłatę i realizują zakup.

Każde zamówienie ma jedną próbę rejestracji u wybranego operatora. Do tej samej otwartej płatności można wrócić z panelu. Po niejednoznacznej rejestracji obsługa uzgadnia stan u operatora przed jakąkolwiek ponowną sprzedażą.

[Stany](PAYMENT_STATES.md) · [Przelewy24](PRZELEWY24.md) · [PayU](PAYU.md) · [Aktywacja](PRODUCTION_PAYMENT_CHECKLIST.md)
