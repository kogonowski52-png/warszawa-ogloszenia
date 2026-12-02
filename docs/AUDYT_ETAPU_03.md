# Audyt Etapu 03

Właściciel zaakceptował D · Warsaw Marketplace Premium i commit `c6fd917` jako bazę. Etap 03 jest na gałęzi `etap-03/fundament-laravel`. Zmiany obejmują działający fundament, migracje, sprawdzenie instalacji i testową paczkę. [Baza PR #1](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/1) · [Przebieg Etapu 02](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/runs/46795507646)

## Zakres i wersje

| Warstwa | Weryfikowana wersja lub kontrakt |
|---|---|
| Aplikacja | PHP 8.4.28 i Laravel 13.45.0, Blade, sesje i cache plikowe, kolejka MySQL. |
| Baza | MySQL 8.4.13 w próbie, InnoDB i `utf8mb4_0900_ai_ci`, UTC, klucze obce, indeksy i ceny w groszach. |
| Frontend | Tailwind CSS 4.3.5, Alpine CSP 3.17.6, Vite 8.4.0, lokalny Manrope i WebP. |
| Narzędzia | Composer 2.11.3 i Node.js 24 w budowaniu/testach. PHPUnit 13.4.8, Pint 1.32.3, Larastan 3.15.0 / PHPStan 2.3.7 oraz Playwright 1.65.2. |

Działające trasy publiczne to główna, kategorie, wyszukiwanie, szczegóły publicznego ogłoszenia i mapa XML. Layout konta oraz pulpit administracyjny, kolejka, audyt i konfiguracja są chronione przez sesję i uprawnienie. Odczyty wykonują się na bazie. Obsługa rejestracji, logowania i nadawania ról należy do Etapu 04. Rzeczywiste obiekty biznesowe pojawią się w późniejszych modułach. [Kontrakty](ARCHITECTURE.md)

Trzy migracje obejmują Identity, katalog i tabele wykonawcze. Diagram wskazuje klucze i mapuje stan fizyczny do dalszego modelu. Po czystym imporcie dostępne są kategorie, lokalizacje i nieprzydzielone role. [Migracje i ERD](DATABASE.md)

## Wyniki weryfikacji

| Kontrola | Wynik lokalny |
|---|---|
| Composer validate i instalacja, PHP lint, Pint, Larastan | Pomyślnie. Pint sprawdził 38 plików. Osobna instalacja `vendor/` z `--no-dev` i kontrola wymagań platformy przeszły. |
| PHPUnit na MySQL | 8/8 testów, 70 asercji. Odczyt tylko opublikowanych ogłoszeń, FK, filtr i cena, bezpieczne renderowanie, uprawnienie administratora i polityka właściciela, idempotencja oraz blokada kolejki. |
| Import na MySQL 8.0.46 | Ten sam SQL przeszedł dodatkowy import. Potwierdzono 14 tabel InnoDB z `utf8mb4`, trzy znaczniki migracji, 20 kategorii oraz pustą bazę użytkowników i ofert. |
| npm i Vite | Kompilacja zakończona pomyślnie, oba audyty npm bez zgłoszonych podatności. |
| Apache i ZIP | Odseparowany dokument główny, import pustej instalacji z SQL, poprawne ścieżki i przekierowania, blokada prywatnych plików, niedozwolonych mediów i CRON po HTTP, izolacja cookie sesji. |
| Diagnostyka | Dostęp po TLS z poprawnym tokenem, odmowa HTTP i HTTPS bez tokenu, weryfikacja przekierowania, PHP, MySQL, WebP i prywatnych katalogów. Usunięcie skryptu potwierdzone odpowiedzią 404. |
| Przeglądarka | 18/18 testów i 18 zrzutów. Macierz 390, 768 i 1440 px, brak wykrytych naruszeń axe i poziomego przepełnienia w sprawdzonych widokach. Testy obejmują filtry, klawiaturę, kartę oferty i panel administracyjny. |
| Budżet zasobów | Strona główna pobrała 99 976 B na telefonie i 181 124 B na desktopie przy limicie 350 000 B. CLS wyniósł 0,000 w obu pomiarach. |
| Prototypy A–D | 116/116 testów regresji. |

[Zrzuty z Chromium](../artifacts/foundation/README.md) · [Testy](TESTING.md)

GitHub Actions wykonuje niezależne kontrole fundamentu i prototypów. Przebieg fundamentu publikuje `warszawa-uslugi-etap-03` z paczką, sumą SHA-256, raportami i zrzutami. [Przebiegi Etapu 03](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions?query=branch%3Aetap-03%2Ffundament-laravel)

## Dowody i ograniczenia

- Testowa paczka rozdziela `public_html/ogloszenia/` i `warszawa-private/`. Zawiera zależności Composer bez dev, skompilowane assety, SQL, manifest sum, konfigurację przykładową i niezależną diagnostykę. [Instrukcja instalacji](INSTALLATION_AZ_PL.md)
- Próba używa Apache 2.4.71 i MySQL, kopiowania rozpakowanych plików do osobnego docroot oraz klienta MySQL do importu tego samego SQL, który użytkownik wczyta w phpMyAdmin. Zgodność pakietu wymaga prób w jego panelu, phpMyAdmin, FTPS i harmonogramie.
- Początkowa próba w Codex dostała `CONNECT 403` dla czterech artykułów AZ.pl oraz endpointu audytu Packagist. Kontrola Composer audit jest osobnym obowiązkowym krokiem GitHub Actions. [AZ.pl](HOSTING_AZ_PL.md) · [Workflow](../.github/workflows/foundation.yml)
- Środowisko testowe weryfikuje ograniczoną kolejkę i kontrolne zdarzenie. Przyszłe procedury wygasania, odnowień, kampanii, poczty, multimediów, statystyk i sitemap będą osobnymi zadaniami domenowymi. Na AZ.pl trzeba potwierdzić dostęp do prywatnego katalogu, `.htaccess`, MySQL, SMTP, PHP i prywatnego harmonogramu z PCNTL. [Diagnostyka](HOSTING_DIAGNOSTICS.md)
- Etap 04 obejmuje uwierzytelnianie, rejestrację, weryfikację, odzyskanie dostępu, uprawnienia, sesje i profil. Operacje na danych instalacyjnych oraz wdrożenie wymagają osobnego odbioru.

[Próby automatyczne](TESTING.md) · [Status projektu](PROJECT_STATUS.md)
