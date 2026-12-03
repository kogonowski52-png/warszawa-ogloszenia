# Aktualizacja Etapu 06 do Etapu 07 przez FTPS i phpMyAdmin

Punkt wyjścia to pełna instalacja Etapu 06 (PR #5, commit `30f89346`) z migracją `2026_12_02_000006_expand_catalog_search`. Paczka Etapu 07 zawiera `sql/upgrade-06-to-07.sql` oraz oddzielny `sql/install.sql` dla pustej bazy. Importuj pliki do tej samej bazy i wybierz dokładnie jeden scenariusz. Próby na kopii obejmują MySQL 8.0 i 8.4. [Instalacja](INSTALLATION_AZ_PL.md)

## Kopia i okno prac

1. Zweryfikuj SHA-256 pobranego ZIP. Rozpakuj paczkę lokalnie i sprawdź wersję PHP, GD z WebP, Fileinfo, PDO MySQL, limity PHP/MySQL oraz zdolność uruchomienia krótkiego CRON przez [diagnostykę AZ.pl](HOSTING_DIAGNOSTICS.md).
2. Na kopii środowiska przećwicz import, krótkie przestoje oraz przywrócenie. W oknie prac wstrzymaj CRON i ruch wyłącznie w podkatalogu `/ogloszenia/`. W phpMyAdmin wyeksportuj całą bazę z danymi i schematem. Pobierz przez FTPS kopie publicznego podkatalogu i katalogu prywatnego, łącznie z `.env`, `storage`, zdjęciami i znacznikami instalacji. Chroń kopię zgodnie z polityką prywatności.
3. W phpMyAdmin zaimportuj `sql/upgrade-06-to-07.sql`. Skrypt dodaje tabele, uprawnienia i indeks dla powiadomień o ulubionych. W zakładce z danymi `migrations` sprawdź wpis `2026_12_02_000007_create_communications`. Kontrolny test instalatora oczekuje pełnego schematu. Stare konta, oferty, zdjęcia, ulubione, katalog i zapisane wyszukiwania pozostają w tej samej bazie.
4. Przez FTPS wgraj nowy kod, `vendor` i zasoby do odpowiednich katalogów. Zachowaj `APP_KEY`, adres i bazę z istniejącego `.env`, ustawienia SMTP i CRON, stan instalacji oraz zawartość `storage`. Podmień katalogi kodu jako komplet w granicach podkatalogów portalu. Zachowaj wyłącznie do odczytu kopię starej wersji poza katalogiem publicznym. Przenieś przed przełączeniem zbędne pliki cache konfiguracji i widoków z katalogów `bootstrap/cache` oraz `storage/framework/views` do prywatnej kopii.
5. Sprawdź HTTPS, stronę główną domeny, logowanie, własne oferty i zdjęcia, wyszukiwanie i alerty. Przejdź cały przepływ wiadomości testowej na dwóch kontach, razem z odczytem, zdjęciem, powiadomieniem i ustawieniami preferencji. Włącz CRON i sprawdź pulpit kolejki oraz pocztę w środowisku testowym. Wznów zwykły ruch po weryfikacji.

## Przywrócenie

Błędy DDL w MySQL mogą zostawić część zmian. Jeżeli import lub próba po aktualizacji się nie powiedzie, utrzymaj okno prac i CRON wstrzymany. Przywróć razem zgodny komplet plików prywatnych i publicznych, bazę oraz `storage` z tej samej kopii. W razie wznowienia ruchu po aktualizacji uzgodnij zachowanie nowych wiadomości i danych przed odtwarzaniem kopii. Po kontroli wersji Etapu 06 przywróć CRON i ruch. [Wdrożenie](DEPLOYMENT.md)
