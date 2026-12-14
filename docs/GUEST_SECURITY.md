# Bezpieczeństwo oraz prywatność publikacji gości

Adres porównujemy przez HMAC z kluczem instalacji. Wysyłka korzysta z zaszyfrowanego adresu i zadania pocztowego bez sekretu w metadanych kolejki. Token ma losową wartość, przeznaczenie, zakres, termin i skrót w bazie. GET otwiera formularz. Formularz POST z CSRF zużywa token pod blokadą i zmienia identyfikator sesji. Fragment URL usuwa skrypt lokalny. Kod można także wpisać ręcznie. Obrót tokenów po skutecznej wymianie chroni wcześniej otrzymaną wiadomość przed unieważnieniem przez anonimową próbę odzyskania.

Sesja gościa ma zakres pojedynczej publikacji, rozmowy lub potwierdzonego e-maila i ważność do dwóch godzin. Sprawa przeniesienia ma własne potwierdzenie i ważność 15 minut. Strony prywatne wysyłają `no-store`, `no-referrer` i `noindex`. Produkcja używa HTTPS i oddzielnych cookies profili. Prywatne strony zarządzania pozostają poza powierzchniami reklamowymi.

Honeypot, limity, deduplikacja, moderacja i istniejące sygnały nadużyć działają przed publikacją. Publiczny formularz może używać Turnstile po wprowadzeniu kluczy w prywatnej konfiguracji `GUEST_TURNSTILE_SITE_KEY` i `GUEST_TURNSTILE_SECRET_KEY`. Warstwa serwerowa weryfikuje przeznaczenie oraz nazwę hosta. E-mail pozostaje obowiązkowy niezależnie od ustawień dodatkowych. Na instalacji ze współdzielonym IP sygnały wspierają ocenę operatora.

Żądania dostępu, korekty i usunięcia można skierować do centrum pomocy. Formularz publikacji wymaga akceptacji wersji zasad i nie zbiera marketingu. Sprzątanie szkiców, linków i rozmów działa w krótkich uruchomieniach CRON. Dane potwierdzone wymagają decyzji właściciela danych i oceny obowiązków prawnych. Dokumenty sprzedaży pozostają rozliczalne po usunięciu ogłoszenia.

[Polityka bezpieczeństwa](SECURITY.md) · [Retencja i kolejka](QUEUE_HISTORY.md)
