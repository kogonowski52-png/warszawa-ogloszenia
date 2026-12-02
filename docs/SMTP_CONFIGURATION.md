# Poczta SMTP na AZ.pl

W panelu hostingu utwórz skrzynkę nadawczą portalu i odczytaj zalecane parametry SMTP. Ustaw w prywatnym `.env` wartości `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` (np. `smtps` na 465 lub `smtp` z STARTTLS na 587 zgodnie z dostawcą), `MAIL_USERNAME`, `MAIL_PASSWORD` i `MAIL_FROM_ADDRESS`. Potwierdź uwierzytelnienie i weryfikację TLS. `APP_URL` wskazuje rzeczywisty adres portalu z prefiksem.

Poczta systemowa trafia do kolejki MySQL i jest przetwarzana przez krótki prywatny CRON. Szablon po polsku zawiera logo, wariant tekstowy i URL. Kontroluj liczbę błędów i czas dostarczenia. Produkcja powinna dostać wysyłkę do testowego odbiorcy, sprawdzoną aktywację i reset oraz poprawne adresy przed włączeniem publicznej rejestracji.

1. W DNS odczytaj istniejący rekord SPF domeny i uzgodnij z operatorem dozwolonych nadawców w jednym rekordzie.
2. Włącz DKIM w panelu wybranego dostawcy. Opublikuj jego selektor i klucz publiczny zgodnie z instrukcją operatora.
3. Uzgodnij politykę DMARC zgodną z rzeczywistymi nadawcami. Rozpocznij od monitoringu, a ostrzejszy tryb zastosuj po sprawdzeniu raportów i dopasowania domen SPF lub DKIM.
4. Wyślij próbkę przez rzeczywistą skrzynkę i sprawdź `Authentication-Results` u odbiorcy. Zachowaj prawidłowe działanie poczty obecnej strony głównej domeny.

Próba CI używa lokalnego serwera SMTP Mailpit. Ustawienia DNS i dane skrzynki właściciel weryfikuje na koncie AZ.pl. [Instalacja testowa](INSTALLATION_AZ_PL.md)
