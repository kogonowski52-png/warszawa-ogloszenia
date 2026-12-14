# Testowa instalacja Warszawa Usługi na AZ.pl

Paczka Etapu 13 służy do próby na osobnej bazie i odizolowanym środowisku testowym. Wybierz PHP 8.4 z PDO MySQL, GD z obsługą JPG, PNG i WebP, XMLWriter i pozostałymi rozszerzeniami wskazanymi w diagnostyce. EXIF służy automatycznej korekcie orientacji JPG. Użyj MySQL 8.0.16 lub nowszego, silnika InnoDB i `utf8mb4`. Parametry rzeczywistego pakietu wymagają sprawdzenia. [Diagnostyka](HOSTING_DIAGNOSTICS.md)

Docelowa ścieżka portalu to `https://warszawa-uslugi.pl/ogloszenia/`. Pierwszy test używa niezależnego środowiska. Główny portal domeny i jego konfiguracja pozostają odizolowane od plików instalacji.

## Zawartość ZIP

| W paczce | Umieszczenie |
|---|---|
| `public_html/ogloszenia/` | Nowy katalog pod faktycznym docroot testowej domeny. Zawiera `index.php`, `.htaccess`, skompilowany `build/`, logo i katalog na dotychczasowe dopuszczone media. Nowe zdjęcia ogłoszeń i załączniki rozmów są w prywatnym storage. |
| `warszawa-private/` | Katalog rodzeństwa całego docroot. Laravel, `vendor/` bez zależności deweloperskich, konfiguracja, storage i CLI. |
| `sql/install.sql` | Import tylko do pustej, dedykowanej bazy. Zawiera schemat, znaczniki migracji i słowniki systemowe. |
| `sql/upgrade-06-to-07.sql` | Import na kopii istniejącej bazy Etapu 06. [Aktualizacja](UPGRADE_STAGE_06_TO_07.md) |
| `sql/upgrade-07-to-08.sql` | Import na kopii istniejącej bazy Etapu 07. [Aktualizacja](UPGRADE_STAGE_07_TO_08.md) |
| `sql/upgrade-05-to-06.sql` | Import na kopii istniejącej bazy Etapu 05 według osobnej instrukcji. [Aktualizacja](UPGRADE_STAGE_05_TO_06.md) |
| `sql/upgrade-08-to-09.sql` | Import na kopii istniejącej bazy Etapu 08. [Aktualizacja](UPGRADE_STAGE_08_TO_09.md) |
| `sql/upgrade-09-to-10.sql` | Import na kopii bazy Etapu 09. [Aktualizacja](UPGRADE_STAGE_09_TO_10.md) |
| `sql/upgrade-10-to-11.sql` | Import na kopii bazy Etapu 10. [Aktualizacja](UPGRADE_STAGE_10_TO_11.md) |
| `sql/upgrade-11-to-12.sql` | Import na kopii bazy Etapu 11. [Aktualizacja](UPGRADE_STAGE_11_TO_12.md) |
| `sql/upgrade-12-to-13.sql` | Import na kopii bazy Etapu 12. [Aktualizacja](UPGRADE_STAGE_12_TO_13.md) |
| `diagnostics/` i `SHA256SUMS` | Tymczasowe narzędzie i manifest do lokalnego sprawdzenia paczki. |

Przy innym położeniu katalogów zmień ścieżkę wskazującą na ten sam prywatny katalog w `index.php`, opcjonalnym `cron-5min.php` i kopii skryptu diagnostycznego. Powinna znajdować się poza docroot wszystkich domen konta i być dostępna przez `open_basedir` dla tego PHP. Zanim dodasz PHP, zapisz kontrolne odpowiedzi istniejącej strony i podstrony w katalogu głównym. [Kontrakt public/private](HOSTING_AZ_PL.md)

## Procedura przez FTPS i phpMyAdmin

1. Rozpakuj ZIP lokalnie i sprawdź SHA-256. Wskaż bazę wyłącznie dla tej próby i połącz się w phpMyAdmin kontem z uprawnieniami tworzenia tabel w tej bazie.
2. W zakładce **Import** wczytaj `sql/install.sql` jako SQL i UTF-8. Sprawdź raport importu oraz obecność trzynastu wierszy w `migrations`. Jeżeli baza nie jest pusta lub import zostanie przerwany, wykonaj kolejną próbę w nowej dedykowanej bazie po sprawdzeniu przyczyny. Dla PHP aplikacji użyj konta z DML w tej bazie.
3. Skopiuj `.env.example` do `.env` w katalogu prywatnym. Ustaw rzeczywisty adres testowy z końcówką `/ogloszenia`, dane MySQL, `APP_ENV=production`, `APP_DEBUG=false` i `PORTAL_INDEX=false`. W `APP_KEY` wpisz prefiks `base64:` i Base64 z 32 losowych bajtów. Wygeneruj go lokalnie z zaufanego generatora, np. poleceniem `openssl rand -base64 32`. Każda instalacja ma własny klucz, który zachowuje przy aktualizacjach. Konfigurację SMTP wpisuj wyłącznie w prywatnym pliku.
4. Przez FTPS prześlij katalog prywatny i dopiero potem zawartość `ogloszenia/`. Upewnij się, że klient przesłał `.htaccess` portalu, `media/.htaccess` i podkatalogi zapisu. Użytkownik PHP musi odczytać kod i mieć zapis w `storage` oraz `bootstrap/cache`. `.env` powinien być dostępny wyłącznie dla konta i właściwego procesu PHP. Środowisko testowe wymaga HTTPS.
5. Otwórz `/ogloszenia/`, `/ogloszenia/kategorie` i `/ogloszenia/szukaj`. Sprawdź grafikę, CSS i czcionki, przekierowanie adresu bez końcowego ukośnika, odrzucenie żądań do `.env`, `vendor` i `cron-5min.php`, scope cookie oraz zachowanie istniejącej strony. Pusta lista ofert jest oczekiwanym wynikiem po czystym imporcie.
6. Uruchom i usuń [tymczasową diagnostykę](HOSTING_DIAGNOSTICS.md). Na potwierdzonym PHP CLI, jeśli harmonogram AZ.pl to umożliwia, wskaż prywatne `bin/queue-tick.php` albo lokalne `ogloszenia/cron-5min.php` w mechanizmie hostingu. Sprawdź wykonanie CLI i odmowę HTTP. PHP CLI bez PCNTL obsługuje maksymalnie jedno zadanie na wywołanie, z ograniczeniami po stronie operacji i transportu. [Cykl i CRON](LISTING_LIFECYCLE.md)
7. Zachowaj zanonimizowane wyniki. Po konfiguracji poczty wykonaj procedurę pierwszego administratora i potwierdź rejestrację oraz odzyskiwanie dostępu na testowym koncie. Obsługa pierwszej instalacji z poziomu UI, aktualizacji i odtwarzania pozostaje częścią Etapu 22.

Po rozpakowaniu i imporcie uruchomienie składa się z żądań Apache/PHP i opcjonalnego okresowego PHP CLI. Test techniczny używa kopii plików do osobnego docroot oraz importu tego samego SQL przez klienta MySQL, który symuluje rezultat importu w phpMyAdmin.

Archiwum ustawia `0755` dla katalogów publicznych oraz `0644` dla plików publicznych, w tym `.htaccess`, `index.php` i zasobów `build/`. Katalog prywatny używa `0750` dla katalogów i narzędzi wykonywalnych oraz `0640` dla zwykłych plików. Zachowaj te tryby przy przesyłaniu. Jeśli klient FTPS narzuca własne tryby, ustaw je w panelu hostingu i sprawdź właściciela oraz grupę procesu PHP. Sam proces PHP musi mieć zapis do `storage` i `bootstrap/cache`, a pliki `.env` i konfiguracja diagnostyki mają tryb `0600` i pozostają poza docroot.

Po imporcie możesz utworzyć pierwszego superadministratora po HTTPS i zakończyć aktywację z 2FA. Do rejestracji nowych kont ustaw wersje i adresy zweryfikowanych dokumentów prawnych. Utwórz testowe ogłoszenie, prześlij zdjęcia, zatwierdź i opublikuj ofertę. Porównaj odpowiedzi prywatnego i publicznego adresu zdjęcia po wygaśnięciu. [Pierwszy administrator](ACCOUNT_SECURITY.md) · [SMTP](SMTP_CONFIGURATION.md) · [Google](GOOGLE_OAUTH.md) · [Aktualizacja](UPGRADE_STAGE_05_TO_06.md)

Wyszukiwanie i autocomplete korzystają z lokalnego MySQL. Mapa może użyć dostawcy HTTPS po konfiguracji w prywatnym pliku. Z pustym adresem dostępna jest mapa referencyjna. CRON oprócz bieżącej kolejki aktualizuje indeks i sprawdza powiadomienia z zapisów. [Mapa](MAP_INTEGRATION.md) · [Dane](LOCATION_DATA_SOURCES.md) · [Powiadomienia](SAVED_SEARCHES.md)

Po uruchomieniu zweryfikuj dwa niezależne konta, rozpoczęcie rozmowy z oferty, odczyt, załączenie zdjęcia, zmianę częstotliwości powiadomień i wywołanie CRON przy działającym SMTP. Sprawdź odmowę zdjęcia zalogowanemu użytkownikowi spoza rozmowy. W **Komunikacja → Kolejka** sprawdź stan testowej wysyłki. [Instrukcja kolejki](NOTIFICATION_QUEUE.md) · [Kompatybilność AZ.pl](HOSTING_AZ_PL.md)

Po instalacji sprawdź `/ogloszenia/firmy`, publikację pierwszej rzeczywistej wizytówki i dostęp do zachowanych rozmów po aktualizacji. Zadania katalogu używają tego samego prywatnego CRON co ogłoszenia i poczta. [Katalog firm](COMPANY_DIRECTORY.md)

Po imporcie Etapu 09 zweryfikuj `/ogloszenia/zlecenia/`, szkic, moderację i odczyt chronionego zdjęcia we właściwych rolach. Uruchom harmonogram i sprawdź, czy kolejka dopasowań jest opróżniana. Dopiero po potwierdzeniu na kopii konfiguracji używanej w AZ.pl oceń dostępne limity. [Giełda](SERVICE_REQUESTS.md)

W paczce Etapu 10 zachowaj `FINANCE_MODE=DISABLED`. Do osobnego testu operatora użyj środowiska SANDBOX zgodnie z rozdziałem o płatnościach. Dompdf potrzebuje dostępu do prywatnego katalogu cache oraz rozszerzeń XML i DOM. [Płatności](PAYMENTS.md) · [KSeF](KSEF_20.md)

## Etap 12 · kampanie bezpośrednie

Z GitHub Actions pobierz ZIP, SHA-256 i plik SQL odpowiadający poprzedniemu wydaniu. Nową bazę inicjuje install.sql, a istniejącą instalację Etapu 11 aktualizuje upgrade-11-to-12.sql. Przykładowe ustawienia reklam są wyłączone. Sprawdź GD z JPEG, PNG i WebP w diagnostyce, a po instalacji /ogloszenia/reklama/ oraz prywatny CRON. [Aktualizacja](UPGRADE_STAGE_11_TO_12.md) [Host](HOSTING_AZ_PL.md)

## Etap 13 · obecna baza i prywatność

Nową bazę Etapu 13 inicjuje `sql/install.sql`. Istniejącą, zweryfikowaną bazę Etapu 12 aktualizuje `sql/upgrade-12-to-13.sql`. Po imporcie otwórz centrum prywatności w `/ogloszenia/prywatnosc` i sprawdź, czy panel AdSense pokazuje wyłączoną emisję. `PORTAL_ADSENSE_LIVE_APPROVED` i `FINANCE_KSEF_PRODUCTION_APPROVED` zostaw ustawione na `false`, a `FINANCE_MODE` na `DISABLED`. W archiwum odpowiednie instrukcje są w `ADSENSE.md`, `CMP.md` i `AKTUALIZACJA.md`. [AdSense](ADSENSE.md) · [CMP](CMP.md) · [Aktualizacja](UPGRADE_STAGE_12_TO_13.md)

## Etap 14.1

Paczka Etapu 14.1 zawiera `sql/install.sql` dla Warszawy, `sql/install-ostroleka.sql` dla Ostrołęki oraz `sql/upgrade-14-fix-to-14-1.sql` dla istniejącej bazy po Etapie 14 FIX. Importuj jeden plik odpowiedni do profilu i rodzaju operacji. Każda instalacja ma własny klucz, bazę, prywatny katalog i ścieżkę cookies.

Sprawdź dostarczanie poczty na kontrolowany adres przed uruchomieniem publikacji gości. Ustawienia publikacji są w **System → Publikacje bez konta**.

[Próba i wycofanie aktualizacji](UPGRADE_STAGE_14_TO_14_1.md) · [Profil instalacji](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md)
