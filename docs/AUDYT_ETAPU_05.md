# Audyt Etapu 05 · System ogłoszeń Warszawa Usługi

Gałąź `etap-05/system-ogloszeniowy` bazuje na commicie `445c9e03f8d59e7ef4f8e40bee2d1d47f4c3ef6c`, czyli zweryfikowanym stanie PR #3. Aplikacja używa koncepcji D, Blade, Tailwind CSS, Alpine.js, Laravel 13, PHP 8.4 i MySQL. Zmiany przygotowano do odbioru technicznego na osobnym PR w trybie szkicu. [Architektura](ARCHITECTURE.md) · [Koncepcja D](DESIGN_FINAL.md) · [Baza Etapu 04](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/3)

## Funkcje i weryfikacja

| Obszar | Co działa | Dowód |
|---|---|---|
| Ogłoszenie i kreator | Dwanaście rodzajów przypisanych do kategorii. Dziewięć kroków, zapis w MySQL, powrót, autosave z wersją, walidacja, podgląd tekstu i kompletnej oferty. Publikacja zachowuje identyfikator ogłoszenia. | PHPUnit, scenariusz prywatny i firmowy Playwright. [Kreator](LISTINGS.md) |
| Pola i ceny | Dziedziczone definicje, typy pól od tekstu po zakres z jednostką, zestawy dla motoryzacji, nieruchomości, pracy, usług i elektroniki. Walidacja zależności kwot i grosze jako liczby całkowite. | Testy jednostkowe cen i integracyjne formularzy. [Atrybuty](LISTING_ATTRIBUTES.md) · [Ceny](LISTING_PRICING_POLICY.md) |
| Zdjęcia | Wielokrotny upload z plików lub przeciągania, postęp i ponowienie, miniatury, zmiana kolejności, okładka, obrót, usuwanie i galeria. Trzy warianty WebP, filtrowanie plików i prywatny katalog. | E2E z przesłaniem prawdziwych WebP, testy PHP dla różnych formatów, uprawnień, limitu i odrzucenia błędnego pliku. [Zdjęcia](LISTING_MEDIA.md) |
| Publikacja i moderacja | Jawne stany, porównanie rewizji, odrzucenie i poprawki, uzasadnienia, notatki oraz historia. Edycja aktywnej oferty wstrzymuje jej widoczność. Moderator może zatwierdzić ofertę, a właściciel publikuje przy ponownej ocenie warunków. | E2E publikacji i edycji oraz PHPUnit stanów. [Cykl](LISTING_LIFECYCLE.md) · [Moderacja](LISTING_MODERATION.md) |
| Limity | Limit aktywnych i darmowych ofert, zdjęcia, okresy i odnowienia według polityki. Płatna oferta wymaga ważnego, jednokrotnego uprawnienia. | Testy manipulacji statusem, płatnością i ponownego użycia uprawnienia. Równoległe próby publikacji ostatniego miejsca w izolowanej bazie. [Polityka](LISTING_PRICING_POLICY.md) |
| Właściciel | Zakładki statusów, wyszukiwarka, sortowanie, paginacja, liczniki, operacje zbiorcze, kopia jako szkic, edycja, wstrzymanie, rezerwacja, zakończenie, odnowienie i archiwizacja. | Testy uprawnień, operacji zbiorczych i cyklu. [Moje ogłoszenia](LISTINGS.md) |
| Katalog i SEO | Aktualne sekcje z MySQL, publiczna karta i kontakt, podobne oferty, linki kategorii i lokalizacji, canonical, Open Graph, BreadcrumbList i paginowana mapa XML. Stary slug ma 301, oferta niepubliczna 404, zakończony publiczny adres 410 z ogólną informacją. | E2E i testy widoczności. [Adresy i indeksowanie](LISTINGS.md) |
| Kontakt, ulubione i zgłoszenia | Ujawnienie telefonu po weryfikacji e-maila, link połączenia, publiczny profil, zapis sesyjny z bezpiecznym scaleniem, formularze zgłoszeń gościa i konta, statusy i proste odwołanie. | Testy prywatności, ulubionych, zgłoszeń i pracy moderatora. [Kontakt](LISTINGS.md) · [Zgłoszenia](LISTING_MODERATION.md) |
| Statystyki | Dzienna agregacja rzeczywistych zdarzeń, przybliżony licznik unikalnych odbiorców, wykres i popularność aktualizowana przez CRON. | Testy zdarzeń i zabezpieczeń, zrzut panelu właściciela. [Statystyki](LISTING_ANALYTICS.md) |
| Dane i administracja | Własny eksport CSV/JSON, podgląd CSV, błędy i duplikaty oraz import partiami do szkiców. Panel ofert, kolejka moderacji, galeria, historia, zgłoszenia, limity, polityki, operacje zbiorcze, eksport i audyt. | PHP, E2E panelu i zrzuty z działającej aplikacji. [Import i eksport](LISTING_IMPORT_EXPORT.md) |
| Reklamy | Komponenty D mają identyfikatory miejsc na głównej, w katalogu, wynikach i na karcie. Miejsce bez kampanii pozostaje ukryte. | Widoki i kontrola wizualna. [Rozmieszczenie reklam](AD_PLACEMENTS.md) |

## Architektura i migracja

Piąta migracja rozszerza istniejącą tabelę `listings`. Dodaje dziesięć tabel reguł kategorii, zdjęć, rewizji, zdarzeń, uprawnień i historii publikacji, ulubionych, zgłoszeń, dziennych statystyk oraz importów. Publiczny odczyt łączy status, widoczność, daty i dostępność powiązań. Podczas publikacji MySQL blokuje rekord właściciela, ofertę i aktualną politykę. Wersja robocza jest zapisana oddzielnie od pól wyświetlanych w katalogu. [ERD](DATABASE.md#erd-fizyczny-etapu-05)

Czysta instalacja pozostawia bazę bez przykładowych kont i ogłoszeń. Próba aktualizacji z czterech do pięciu migracji sprawdza istniejące konto, identyfikator oraz cenę oferty, rolę, uprawnienia, sesję, profil, firmę, zgodę i wpis konfiguracji w cache. Skrypt testowy importuje ten sam plik aktualizacji na MySQL 8.0 i 8.4. Pakiet zawiera instrukcję kopii i przywracania spójnej pary bazy i plików. [Aktualizacja](UPGRADE_STAGE_04_TO_05.md)

## Testy i kontrola obrazu

| Kontrola | Wynik lokalny |
|---|---|
| PHP 8.4.28 · PHPUnit | 45 testów i 469 asercji. Zestaw obejmuje 35 testów funkcjonalnych oraz 10 jednostkowych. |
| Chromium · prototypy A–D | 116 testów zakończonych powodzeniem. |
| Chromium · paczka portalu | 26 testów w czterech grupach. Czysta instalacja 14, katalog i panel z danymi testowymi 4, konta 6, pełne cykle ogłoszeń 2. |
| SQL | MySQL 8.0.46 i 8.4.13, osobny czysty import i aktualizacja Etapu 04 na obu wersjach. |
| Instalacja | Apache z testowym HTTPS pod `/ogloszenia/`, oddzielny docroot, sprawdzenie przekierowań, izolacji starej strony, chronionych plików i cookies, diagnostyka usunięta po teście. |
| Narzędzia | PHP lint, Pint, Larastan, Composer validate i audit, npm audit obu drzew zależności oraz Vite. |
| CRON | Dzierżawa kolejki, wygasanie na zainstalowanym ZIP oraz pojedyncze zadanie z wyłączonymi funkcjami PCNTL. Odmowa publicznego żądania HTTP. |

Pierwszy przebieg Playwright natrafił na wyścig przy pomiarze dostępności tuż przed przekierowaniem do kroku 9. Test czeka teraz na zakończenie przejścia. Przegląd zrzutów pokazał też, że na 320 px nawigacja konta zajmowała miejsce formularza. W mobilnym kreatorze formularz zaczyna się pod nagłówkiem i nawigacją kroków. W teście sprawdzano przepełnienia i automatyczne reguły axe dla A/AA. Galeria zawiera 21 rzeczywistych zrzutów, a test klawiaturą objął galerię zdjęć ogłoszenia. [Galeria z ZIP](../artifacts/listings/README.md) · [Strategia testów](TESTING.md)

Aktualne wyniki zdalne i link do zipa są przypisane do szkicu PR oraz przebiegu **Fundament Laravel**. Artefakt `warszawa-uslugi-etap-05` zawiera ZIP testowy, SHA-256, samodzielny SQL aktualizacji i wyniki Playwright. Retencja artefaktu to 30 dni. [GitHub Actions](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/workflows/foundation.yml)

## Pomiar odczytów

Badanie wykonał `scripts/measure-listings.php` na osobnej syntetycznej bazie MySQL 8.4.13, PHP 8.4.28 i 100 właścicielach. Zbiory zawierały 10 tys. i 100 tys. ogłoszeń o różnych datach, statusach, widoczności, cenach i kategoriach. Po wstawieniu danych odświeżono statystyki MySQL. Każdy punkt obejmuje osiem kolejnych odczytów przez jądro HTTP Laravel. Tabela pokazuje dolną medianę czasu całego żądania oraz wartości SQL, CPU, pamięci i liczby zapytań z tej samej próby. Próbki wykonywano sekwencyjnie w kontenerze, bez czasu sieci HTTP, transferu zdjęć i ruchu równoległego. [Surowe pomiary](../artifacts/listings/benchmark.json)

| Oferty | Odczyt | Czas [ms] | SQL [ms] | Zapytania | CPU PHP [ms] | Szczyt PHP [MiB] | HTML [B] |
|---:|---|---:|---:|---:|---:|---:|---:|
| 10 000 | Główna | 21,97 | 5,42 | 9 | 17,67 | 26 | 31 244 |
| 10 000 | Szukaj z frazą i ceną | 24,24 | 11,31 | 7 | 14,00 | 28 | 21 848 |
| 10 000 | Szczegóły | 20,52 | 5,99 | 15 | 16,28 | 28 | 14 605 |
| 100 000 | Główna | 27,16 | 5,02 | 10 | 23,02 | 28 | 32 116 |
| 100 000 | Szukaj z frazą i ceną | 112,11 | 94,82 | 7 | 18,40 | 28 | 21 867 |
| 100 000 | Szczegóły | 24,27 | 6,57 | 15 | 19,71 | 28 | 14 669 |

Pierwsza próba osiągnęła około 910 ms na głównej i 666 ms na karcie przy 100 tys. ogłoszeń. `EXPLAIN ANALYZE` wykazał koszt sortowania i skanowania pustych sekcji. Dodano indeksy katalogowe, a w wybranych zapytaniach wskazano indeks właściwy dla danego zakresu. Wynik wyszukiwania nadal zależy od liczby dopasowań FULLTEXT. Produkcyjny profil ruchu, zasoby MySQL i czasy na AZ.pl wymagają oddzielnego pomiaru.

## Bezpieczeństwo i ograniczenia

- Blokady w transakcjach i indeksy unikalne ograniczają wyścigi, powtórzenia importu i zużycie przydziału. Próby podmiany właściciela, stanu, opłaty i ID zdjęcia nie zmieniają cudzych rekordów. CSRF, filtrowanie danych wejściowych i escapowanie Blade są częścią wspólnej obsługi żądań. [Zabezpieczenia](SECURITY.md)
- Pliki nowych ofert są w prywatnym katalogu. Publiczny odczyt sprawdza stan i powiązanie ze zdjęciem przy każdym żądaniu. Telefon jest szyfrowany i objęty ograniczeniem żądań. Kontakt e-mail pozostaje prywatny. [Media](LISTING_MEDIA.md) · [Prywatność](USER_DATA_PRIVACY.md)
- Projekt zachowuje zdjęcia rewizji przez okres retencji mediów. Klasyfikacja botów i licznik unikalnych odbiorców są przybliżone. Przegląd a11y nie obejmował pełnej macierzy technologii asystujących. [Statystyki](LISTING_ANALYTICS.md) · [Testy](TESTING.md)
- Płatności, rzeczywiste promocje i reklamy, AdSense, wiadomości, rozwinięta taksonomia i pełna procedura DSA mają osobne etapy. Etap 05 dostarcza reguły, uprawnienia, kanał zgłoszeń i miejsca do podłączenia. [Harmonogram](ROADMAP.md)
- Środowisko testowe odtwarza układ plików, SQL i sposób wykonania na hostingu współdzielonym. Oficjalne adresy techniczne AZ.pl nadal zwracają `CONNECT 403` w sieci środowiska. Próba na rzeczywistym pakiecie jest potrzebna do potwierdzenia PHP HTTP/CLI, zasobów, `.htaccess`, prywatnego katalogu, CRON i SMTP. [AZ.pl](HOSTING_AZ_PL.md) · [Diagnostyka](HOSTING_DIAGNOSTICS.md)

Etap 05 jest przygotowany do przeglądu funkcji i paczki testowej. Wdrożenie produkcyjne wymaga odbioru na docelowym pakiecie. Dalszy rozwój pozostaje za osobną decyzją o Etapie 06.
