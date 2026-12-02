# Sesje, weryfikacja dwuetapowa i pierwsze konto

Sesje bazodanowe mają szyfrowany ładunek, oddzielną nazwę i ścieżkę cookie `/ogloszenia/`. Domyślnie cookie ma `Secure`, `HttpOnly` i `SameSite=Lax`. Zapamiętanie korzysta z osobnej nazwy strażnika portalu. Panel wyświetla ostatnią aktywność w strefie Europe/Warsaw oraz ogólną kategorię przeglądarki i systemu. Pełny adres IP i pełny user-agent pozostają poza tabelą sesji.

Zmiany bezpieczeństwa wymagają ponownego potwierdzenia hasła albo powiązanej tożsamości Google. Potwierdzenie ma ważność 10 minut. Wyłączenie 2FA, wygenerowanie nowych kodów, zmiana hasła lub blokada unieważniają odpowiednie sesje i zapamiętanie. Administrator ma krótszą bezczynność w panelu. Jeśli sesja z zapamiętania należy do konta z 2FA, portal ponownie pyta o kod.

TOTP używa aplikacji uwierzytelniającej z QR lub kluczem ręcznym. Sekret jest szyfrowany przez `APP_KEY`. Przetwarzanie kodu jest transakcyjne, a zaakceptowany krok czasowy nie działa ponownie. Osiem kodów odzyskiwania ma skróty w bazie i jest wyświetlanych jednorazowo po utworzeniu. Administracja wymaga aktywnego 2FA. [Role i uprawnienia](ROLES_PERMISSIONS.md)

## Pierwszy superadministrator przez FTPS i przeglądarkę

1. Ukończ import i ustaw prywatne `.env`, poprawny HTTPS oraz SMTP i CRON. Wejdź na adres portalu wyłącznie przez HTTPS.
2. Lokalnie wygeneruj 32 losowe bajty i zachowaj reprezentację heksadecymalną jako jednorazowy sekret. Oblicz SHA-256 dosłownego ciągu bez końcowego znaku nowego wiersza. Możesz użyć lokalnego terminala z `openssl rand -hex 32` i `printf '%s' "$sekret" | openssl dgst -sha256`. Plik zawiera tylko 64 małe znaki heksadecymalne skrótu.
3. Wgraj plik przez FTPS jako `warszawa-private/storage/app/private/admin-install.sha256`. Ogranicz jego odczyt do konta i procesu PHP. Otwórz `/ogloszenia/instalacja/administrator`, podaj sekret, nowy adres, nazwę i własne hasło. Zeskanuj QR i wpisz kod. Zapisz otrzymane kody odzyskiwania.
4. Potwierdź e-mail z wiadomości wysłanej przez kolejkę i sprawdź dostęp do `/ogloszenia/admin`. Znacznik w MySQL zamyka procedurę atomowo po utworzeniu konta. Sprawdź odpowiedź 404 na trasie instalacji. Usuń plik skrótu przez FTPS, jeśli pozostał na dysku. Usuń lokalny sekret instalacyjny oraz tymczasową diagnostykę po testach.

Ochrona obejmuje HTTPS, CSRF, limity, prywatny plik i blokadę rekordu instalacji. Domyślne konto i hasło nie występują w SQL. Dokumentacja dalszej automatyzacji instalatora jest w harmonogramie Etapu 22. [Instalacja testowa](INSTALLATION_AZ_PL.md)
