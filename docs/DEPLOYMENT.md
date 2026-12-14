# Wydania, instalacja i aktualizacja

Testowa paczka Etapu 14 obsługuje czystą instalację w katalogu głównym i podkatalogu oraz aktualizację Warszawy z Etapu 13.3. Instrukcje obejmują dwa niezależne zestawy SQL, prywatne ścieżki, HTTPS, rolę MySQL, CRON i weryfikację kopii. Xostroleka.pl jest pierwszym planowanym wdrożeniem produkcyjnym. [Profile i pliki](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Aktualizacja](UPGRADE_STAGE_13_TO_14.md)

Ta procedura jest projektem wykonania w Etapie 22. Bramka docelowego środowiska to instalacja tylko przez FTP/FTPS i phpMyAdmin na testowym koncie odpowiadającym pakietowi AZ.pl, w podkatalogu izolowanym od obecnej strony. Kryteria wersji, zasobów, `.htaccess`, SMTP i prywatnego `cron-5min.php` opisuje [profil AZ.pl](HOSTING_AZ_PL.md).

## Kontrakt paczki z GitHub Actions

1. Checkout zatwierdzonego tagu i czyste środowisko PHP 8.4 / Node.js 24. Instalacja z lockfile, testy na MySQL, `composer audit`, weryfikacja platformy na wersji hosta, `npm ci`, kompilacja Vite oraz skan zawartości i zależności. Produkcyjne `vendor/` tworzyć przez `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` w osobnym etapie pakowania.
2. Przygotować publiczne pliki `ogloszenia/` oraz prywatny release i pliki instalacyjne. Skompilowane zasoby mają hashe treści oraz kontrolowany manifest. Zbudować `install.sql` przez eksport czystego schematu z migracji na MySQL, z tabelą migracji, wersjonowaną bazową taksonomią i danymi systemowymi. Import w CI do pustej bazy porównać z wynikiem migracji. Przy aktualizacji osobne `upgrade/<from>-<to>.sql`, sprawdzane na kopii struktury i danych trzech typów kont. Zachować śledzenie rewizji.
3. Artefakt `warszawa-uslugi-<wersja>.zip`, manifest plików z SHA-256, sumy ZIP/SQL, instrukcja i wymagania platformy. Pominąć `.git`, `.env`, prawdziwe dane, logi, kopie, testy, `node_modules`, prototypy oraz zrzuty. Przygotować oddzielne hashe części SQL na wypadek małego limitu importu. Wydanie podpisane lub przez zweryfikowany kanał dystrybucji.
4. Workflow buduje artefakt do pobrania. Publikacja i zmiana produkcji to jawnie zaakceptowana operacja właściciela, wykonywana według runbooka. Ścieżki CI Etapu 01 obejmują prototypy.

## Instalacja pierwsza

1. Przygotuj na AZ.pl osobną bazę i użytkownika z wymaganymi uprawnieniami. Zidentyfikuj docroot i prywatne miejsce. Zapisz kontrolne odpowiedzi istniejącej strony oraz jej reguł przekierowań. Zrób kopię konfiguracji przed operacją i zachowaj sumy paczki. Nowy katalog publiczny należy wyłącznie do portalu.
2. Rozpakuj ZIP lokalnie i prześlij pliki FTPS z kontrolą certyfikatu. Prywatne pliki, plik instalacyjny, `vendor`, storage, logi i konfiguracja umieszczone poza docroot. Publiczny front controller i assety w `ogloszenia/`. Blokuj dostęp z internetu do archiwów, prywatnego runnera i plików ukrytych. Weryfikuj obecność nowych assetów, przejście ścieżki i ewentualne uprawnienia.
3. Przygotuj w katalogu prywatnym krótkotrwałe hasło instalacyjne o wysokiej entropii. Diagnostyka za TLS i autoryzacją sprawdza platformę i uprawnienia. Zakończ przy błędzie bramki hostingu. Potwierdź izolację i ścieżkę CRON przed rozpoczęciem.
4. Importuj czysty `install.sql` do właściwej pustej bazy przez phpMyAdmin. SQL ma jawny marker schematu i brak domyślnego konta administratora. Diagnostyka porówna wersję i istniejące rekordy systemowe, w tym brak zakończonej inicjalizacji. Przy ograniczeniach importu użyj zweryfikowanych części ze spisem kolejności, zapisując raport.
5. Otwórz instalator w publicznym prefiksie z jednorazową autoryzacją z prywatnego pliku i CSRF. Podaj URL, DB, konto techniczne i SMTP we własnych formularzach. Instalator weryfikuje schemat, generuje losowy `APP_KEY` tylko przy pierwszej instalacji, zapisuje prywatną konfigurację przez plik tymczasowy i rename oraz tworzy pierwszego administratora i znacznik inicjalizacji w jednej transakcji z blokadą. Wymaga silnego hasła, potwierdzenia e-mail i konfiguracji 2FA przed operacjami uprzywilejowanymi. Blokada w bazie oraz w pliku zapobiega powtórzeniu. Przy awarii wznów z bezpiecznego checkpointu, po sprawdzeniu obu markerów.
6. Unieważnij klucz i wyłącz trasę instalatora oraz publiczną diagnostykę. Test nieautoryzowanego dostępu musi dać 403/404. Przeprowadź dostęp administracyjny, SMTP do odbiorcy kontrolnego, próbę zadań CRON z diagnozą i próby odpowiedzi zaakceptowanych przy testowej konfiguracji. Przed pierwszym ruchem aktywuj wyłącznie zweryfikowane integracje.
7. Zweryfikuj czasy, język, URL, dostęp do panelu, pliki niedostępne i stan istniejącej strony. Uruchom kopię początkową, odtworzenie i protokół odbioru.

Nie utrwalać hasła instalatora, kluczy i SMTP w paczce, SQL, logach i publicznych polach raportu. Po konfiguracji minimalne prawa: konto operacyjne ma wymagany DML, czasowe DDL tylko na kontrolowaną instalację i aktualizację.

## Zasady prefiksu

- `APP_URL=https://warszawa-uslugi.pl/ogloszenia`. Trasy, canonical, sitemap, auth, e-mail, podpisy, przekierowania i webhooki mają właściwy prefiks dokładnie raz. Root aplikacji to `/ogloszenia/` ze spójnym końcowym ukośnikiem. Statyczne assety mają jeden uzgodniony base dla Vite i helperów Blade. Test manifestu sprawdza brak ścieżek do `/build/` u korzenia domeny i brak podwójnego prefiksu.
- Dedykowana nazwa cookie sesji portalu, Path=/ogloszenia/, Secure, HttpOnly, SameSite=Lax i host-only. Przy SSR token CSRF w formularzu lub meta, w razie dodatkowych cookies nazwy z własnym namespace. Polityka `Cache-Control: private, no-store` dla konta, płatności i paneli. Statyczne wersjonowane assety z cache immutable.
- `.htaccess` na `ogloszenia/` testowany w środowisku AZ.pl. Dozwolone pliki statyczne zwracane bez front controllera. Pozostałe obsługuje lokalny `index.php`, z zachowaniem query string, rodzaju metody i poprawnych odpowiedzi błędów. Rzeczywista dostępność dyrektyw `RewriteEngine`, `RewriteCond`, `RewriteRule`, `DirectoryIndex`, dyrektyw nagłówków i deny zależy od hostingu. Brak zmian istniejącego `.htaccess` wyżej w drzewie.
- Zakres PWA `/ogloszenia/`, osobny identyfikator cache, zachowanie tras panelu i zwrotów z PSP. Robots i sitemap zgodnie z [SEO](SEO_STRATEGY.md).
- W próbie PHP sprawdzić `/`, istniejące adresy głównej aplikacji, `/ogloszenia/`, dynamiczne oferty, linki e-mail, logowanie i wylogowanie, historię/odświeżenie, assety i fonty, `sitemap.xml`, webhook, instalator, CRON i brak dostępu do plików prywatnych. Sprawdzić cookie w obu aplikacjach. Zmiana HTTPS, DNS i polityk domeny jest odrębną decyzją operatora domeny.

## Aktualizacja przez FTP/FTPS

1. Zweryfikuj podpis/sumy, zgodność wersji, kopie, możliwość przywrócenia oraz plan migracji i spodziewaną długość okna. Wykonaj próbę na kopii danych. Zatrzymaj ruch zapisujący przełącznikiem serwisowym portalu i opróżnij lub bezpiecznie wstrzymaj CRON. PSP otrzymuje udokumentowaną odpowiedź retry albo trwały odbiór zdarzeń zachowujący kompatybilność ze schematem. Odtworzenie zweryfikowanych wpłat po oknie weryfikuj przez uzgodnienie.
2. Backup DB i plików z pasującego checkpointu, zawierający trwałe media i konfigurację. Wgraj wersjonowany prywatny release i nowy komplet publicznych assetów przed przełączeniem. Zachowaj starsze hashe i bieżący manifest aż do zakończenia okresu cofnięcia. Prywatny `.env`, `APP_KEY`, storage, ustawienia i dane pozostają współdzielone pomiędzy wydaniami o kontrolowanej zgodności.
3. Importuj tylko `upgrade/<from>-<to>.sql` i wykonaj weryfikacje postcondition. Zmiany MySQL DDL mogą wykonywać implicit commit, dlatego każdy krok ma warunek przed/po i ślad wznowienia. Stosować expand–migrate–contract w osobnych wydaniach dla większych zmian i odkładać niszczące zmiany do osobnego zatwierdzenia. Przerwany krok wznawia się przez sprawdzenie rzeczywistej struktury, bez ponownego zaciągania danych użytkowników.
4. Przełącz prywatny identyfikator aktywnego release po zweryfikowanej możliwości atomowego rename na danym FTP. Zrebuildować cache przez prywatny runner lub narzędzie z dostępem administracyjnym. ETag i hash assetów zapobiegają wymieszaniu wersji. Wykonaj smoke, wznowienie CRON i uzgodnienie płatności, dopiero potem otwórz ruch.
5. Cofnij kod do poprzedniego release przy kompatybilnym schemacie. Przy utracie kompatybilności potrzebny jest zatwierdzony plan odtworzenia danych i replay zmian, z punktami odcięcia, ochroną nowych zamówień i praktycznym testem. Zawsze zachowaj ostatni spójny artefakt i raport.

[Weryfikacja](TESTING.md) · [Kryteria końcowe](ACCEPTANCE_CRITERIA.md)

## Pierwsza techniczna paczka Etapu 03

`scripts/stage03.sh` z migracji w czystej bazie MySQL tworzy wspólny ZIP, przenosi produkcyjny `vendor/` i skompilowany manifest Vite oraz zachowuje oddzielne katalogi publiczny i prywatny. Przebieg rozpakowuje gotowy ZIP, sprawdza SHA-256, importuje SQL do drugiej bazy i odtwarza istniejącą stronę w katalogu głównym serwera testowego. Apache interpretuje `.htaccess` i wyrzuca żądania prywatnych zasobów, a port HTTPS działa z lokalnym certyfikatem testowym weryfikowanym przez klienta. [Instrukcja AZ.pl](INSTALLATION_AZ_PL.md)

CI publikuje artefakt testowy do pobrania. Produkcyjny instalator, aktualizacje i kopie pozostają zadaniami Etapu 22.

## Paczka Etapu 04

Workflow przygotowuje testową paczkę z kodem, zależnościami, zasobami oraz SQL dla czystej instalacji i aktualizacji. Instalacja używa FTPS, phpMyAdmin i przeglądarki. Pierwszy superadministrator wymaga HTTPS, prywatnego skrótu jednorazowego sekretu, TOTP oraz weryfikacji e-mail. Zachowaj `APP_KEY` przy aktualizacji. [Instalacja](INSTALLATION_AZ_PL.md) · [Aktualizacja](UPGRADE_STAGE_03_TO_04.md) · [Pierwszy administrator](ACCOUNT_SECURITY.md)

## Paczka Etapu 05

Artefakt workflow **Fundament Laravel** zawiera `warszawa-uslugi-etap-05-test.zip`, sumę SHA-256, samodzielny `upgrade-04-to-05.sql` oraz wyniki testów. W środku ZIP są skompilowane zasoby, produkcyjny vendor, diagnostyka, instrukcje i dwa rozłączne warianty SQL. Istniejąca instalacja z Etapu 04 zachowuje bazę, `.env`, klucz szyfrowania i cały prywatny storage. [Instalacja](INSTALLATION_AZ_PL.md) · [Aktualizacja i wycofanie](UPGRADE_STAGE_04_TO_05.md)

Próba wydania uruchamia serwer z plików rozpakowanej paczki. Upload, moderację oraz publikację sprawdza po HTTPS. Wygasanie i obsługę kolejki przez CRON testuje również z wyłączonymi funkcjami PCNTL. Kryterium uruchomienia produkcji obejmuje osobny test aktualizacji, odtwarzania i limitów na wybranym pakiecie AZ.pl. [Cykl i CRON](LISTING_LIFECYCLE.md) · [Audyt](AUDYT_ETAPU_05.md)

## Paczka Etapu 06

Artefakt `warszawa-uslugi-etap-06` zawiera testowy ZIP, SHA-256, samodzielny SQL aktualizacji i wyniki testów. ZIP rozszerza instalator o dane referencyjne, konfigurację map oraz instrukcję przetwarzania zapisanych wyszukiwań. Próba wykonuje czysty import oraz etapowane przejście bazy na MySQL 8.0 i 8.4. [Instalacja](INSTALLATION_AZ_PL.md) · [Aktualizacja](UPGRADE_STAGE_05_TO_06.md)

## Etap 07 · Aktualizacja komunikacji

Workflow **Fundament Laravel** przygotowuje ZIP z pełnym `install.sql`, przyrostowym `upgrade-06-to-07.sql` i SHA-256. Kopia istniejącego portalu obejmuje bazę, `.env`, znaczniki instalacji i cały prywatny `storage`, w tym obrazy rozmów. Przy aktualizacji utrzymaj osobno główny docroot i pliki publiczne w `/ogloszenia/`. CRON korzysta z istniejącego prywatnego wejścia CLI, a klient pobiera zmiany zwykłym HTTPS. Próby wykorzystują Apache, MySQL i Mailpit, a zgodność z pakietem AZ.pl wymaga oddzielnej weryfikacji. [Instalacja](INSTALLATION_AZ_PL.md) · [Aktualizacja i wycofanie](UPGRADE_STAGE_06_TO_07.md) · [Obsługa kolejki](NOTIFICATION_QUEUE.md)

## Etap 08 · Instalacja i aktualizacja katalogu firm

Workflow buduje testowy ZIP dla PHP 8.4 i MySQL z pełnym plikiem instalacji, osobnym `upgrade-07-to-08.sql`, sumą kontrolną i instrukcjami. Zmiany dotyczą wyłącznie portalu pod `/ogloszenia/`. Wspólna dzierżawa CRON obejmuje również retencję spraw, agregację ruchu i fan-out zmian obserwowanych firm. Kopie obejmują prywatne warianty zdjęć, dane i konfigurację. [Instrukcja aktualizacji i odtworzenia](UPGRADE_STAGE_07_TO_08.md)

## Paczka Etapu 09

Przebieg **Fundament Laravel** przygotowuje `warszawa-uslugi-etap-09-test.zip`, `install.sql` i `upgrade-08-to-09.sql`. Paczka oddziela `public_html/ogloszenia` od `warszawa-private`. Umieść pliki przez FTPS i wykonaj import przez phpMyAdmin. Zachowaj `APP_KEY`, zdjęcia i dotychczasową stronę główną. [Instalacja AZ.pl](INSTALLATION_AZ_PL.md) · [Przejście z Etapu 08](UPGRADE_STAGE_08_TO_09.md)

## Etap 10 · sprzedaż i dokumenty

`scripts/stage10.sh` buduje produkcyjny vendor oraz Vite w CI, generuje testowy ZIP, `install.sql` i `upgrade-09-to-10.sql`, następnie weryfikuje instalację na Apache i MySQL. Zmiany publiczne są w `ogloszenia/`. Sekrety, zadania, faktury i zależności pozostają prywatne. Instalacja testowa ma `FINANCE_MODE=DISABLED`. Harmonogram PHP CLI korzysta z istniejącego chronionego wejścia i przetwarza także finansowe zadania MySQL.

[Instrukcja AZ.pl](INSTALLATION_AZ_PL.md) · [Aktualizacja](UPGRADE_STAGE_09_TO_10.md) · [Odtwarzanie finansów](FINANCIAL_DISASTER_RECOVERY.md)

## Etap 11 · monetyzacja

CI przygotowuje paczkę z produkcyjnym vendor i assetami. Do aktualizacji służy `sql/upgrade-10-to-11.sql`. Harmonogram z CLI przelicza krótkie partie na MySQL. Próba paczki obejmuje układ z dotychczasową stroną główną i publicznym podkatalogiem. [Aktualizacja](UPGRADE_STAGE_10_TO_11.md)

## Etap 12 · konfiguracja reklam

Zachowaj oddzielenie docroot, prywatnego katalogu materialów i ścieżki CRON. Skompilowane zasoby i vendor znajdziesz w ZIP. Przełączniki PORTAL_ADVERTISING i PORTAL_AD_SALES mają wartość false w przykładowym środowisku. Przełącznik globalny w bazie oraz własne ceny testowe wymagają decyzji operatora. [Aktualizacja](UPGRADE_STAGE_11_TO_12.md)

## Odbiór CMS

Paczka Etapu 15 zawiera zbudowany frontend, zależności produkcyjne, instalatory obu profili i migrację z 14.1. Sprawdź sumę archiwum, ochronę katalogu prywatnego, pracę CRON i niezależność konfiguracji każdego profilu. Próby newslettera używają wydzielonego SMTP oraz aktywowanego trybu testowego. Import wymaga jawnego włączenia i rejestracji źródła. [Instrukcja aktualizacji](UPGRADE_STAGE_14_1_TO_15.md)
