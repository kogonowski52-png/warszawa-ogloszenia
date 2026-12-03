# Centrum powiadomień

Dzwonek w nagłówku prowadzi do centrum konta i pokazuje liczbę nieprzeczytanych wiadomości systemowych. Centrum porządkuje zdarzenia według daty, filtruje temat i stan, stronicuje od kursora i prowadzi przez chronioną akcję do właściwego miejsca. Użytkownik może oznaczyć wszystkie jako przeczytane, otworzyć pojedynczy wpis lub przenieść go do archiwum. Archiwum pozwala przywrócić wpis. Chronione widoki używają tras pod `/ogloszenia/`. Tekst czatu pozostaje w skrzynce. [Zdarzenia](NOTIFICATION_EVENTS.md) · [Ustawienia konta](NOTIFICATION_PREFERENCES.md)

Wewnętrzne wpisy i SMTP używają wspólnego modelu zdarzeń oraz preferencji. Pole typu i stabilny klucz źródłowy pozwalają dołączyć przyszłe zdarzenia i kanały, w tym Web Push przewidziany w Etapie 19 i opcjonalny SMS. Etap 07 wysyła powiadomienia z działających modułów. Poczta ma szablon HTML z oznaczeniem portalu, wariant tekstowy i kontrolowane linki. Dostęp administracyjny do konfiguracji, kolejki, zgłoszeń i komunikatów korzysta z osobnych uprawnień. [Kolejka](NOTIFICATION_QUEUE.md)

## Komunikaty portalu

Administrator wybiera odbiorcę, zweryfikowane konta albo ich grupę firmową lub prywatną. Komunikat może mieć charakter techniczny, bezpieczeństwa, planowanej przerwy lub ogłoszenia portalu. Przed potwierdzeniem panel pokazuje grupę i szacowaną liczbę adresatów. Limit identyfikatorów utrwala granicę grupy, a wykonanie rewaliduje aktywność i weryfikację kont. CRON zapisuje powiadomienia porcjami i deduplikuje je dla adresata. Dostępne jest zatrzymanie dalszego przetwarzania, obejmujące także zlecenia przed rozpoczęciem przekazania do SMTP. Panel nie zawiera funkcji masowego marketingu. Odczyty panelu, przygotowanie, uruchomienie i wstrzymanie zapisują zdarzenia audytu.
