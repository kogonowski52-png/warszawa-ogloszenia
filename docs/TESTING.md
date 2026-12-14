# Strategia testów

## Etap 14

`bash scripts/stage13.sh` zachowuje wcześniejszy zestaw i uruchamia instalację obu profili, migrację z Etapu 13.3, próby MySQL 8.0 i 8.4, benchmark i galerię. Dwa profile galerii korzystają z niezależnych kont i prawdziwego logowania 2FA. Galeria sprawdza CSS, JavaScript, obrazy, fonty, ścieżki i widoki mobilne. PHPUnit obejmuje szkic, publikację i przywracanie, operacje, odmowę eksportu, powtórzenie wyłącznie zadania kontrolnego, konserwację, filtrowanie i import. [Pomiar](ADMIN_BENCHMARK.md) · [Podgląd](STAGE14_PREVIEW.md)

## Etap 01

`npm ci`, `npx playwright install chromium` i `npm test` w katalogu repozytorium. Playwright uruchamia własny serwer Node na `127.0.0.1:4174` pod `/ogloszenia/`. Port testów można zmienić przez `PROTOTYPE_TEST_PORT`. Ustawienie `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH` wybiera kompatybilny Chromium z systemu. Testy pobierają treść i zasoby przez HTTP, sprawdzają DOM, kontrakty dostępności i wykonują PNG. Zrzuty domyślnie w `artifacts/screenshots/`, w CI pod `test-results/screenshots/`. Wyjściowy wynik runu i przegląd wizualny opisano w [raporcie](PROJECT_STATUS.md).

- Testy stanów i akcji obejmują przełącznik koncepcji, sekcje, frazę bez znaków diakrytycznych, lokalizację, cenę i filtrowanie, sortowanie, przejście grid/lista, obserwowanie i usunięcie, galerię, fokus dialogu, menu mobilne, podgląd szkicu i wyniki puste.
- Automatyczny axe-core sprawdza reguły WCAG 2.0 i 2.1 A/AA na 9 widokach. Testy nie zastępują audytu dostępności WCAG 2.2 i notatek z przeglądu.
- Macierz A, B i C × home, list i detail × 1440 × 1000, 1920 × 1080, 768 × 1024 i 390 × 844. Sprawdza lokalne zasoby, błędy konsoli, szerokość i nawigację mobilną. Dodatkowe pliki `*-home-full.png` dokumentują sekcje poniżej pierwszego ekranu.
- Workflow `.github/workflows/prototypes.yml` uruchamia ten sam zestaw na PR i gałęzi `main`, zachowuje raport HTML i JSON, PNG i ślady błędów. Przegląd kodu i zrzutów to dalsza część odbioru.

## Plan automatyzacji dla produkcji

| Warstwa | Przykładowe scenariusze i bramka |
|---|---|
| PHPUnit jednostkowe | Stany ogłoszeń, reguły kategorii, ceny i zaokrąglenia, dziedziczenie limitu, ważność rezerwacji i dostępność, UTC i zmiana czasu, odmowa PII, budżety AI. |
| Integracja PHP + prawdziwy MySQL | Migracje i import, zakresy FK, równoległa publikacja, blokady, deduplikacja oraz obsługa wyjątku w transakcji, outbox, lease CRON i awarie w połowie partii. Query plan dla filtrów i ruchu docelowego. |
| Testy HTTP i autoryzacji | Sesje i prefiks, niezalogowany, niezweryfikowany, role i izolacja firm, publiczne/prywatne media, upload, blokady, rotacja cookies, noindex i błędy. Testy odmowy obejmują każde chronione działanie. |
| Sandbox integracji | Obaj PSP, różne metody, błędny podpis, niezgodna kwota, callback po czasie, odmowa i timeout, powtórzenie i kolejność, podwójna wpłata, refund, ponowienie faktury i SMTP. Bez danych kart i sekretnych produkcyjnych w CI. |
| Playwright | Gość → oferta → konto → kontakt, kreator z uploadem → moderacja → publikacja, promocja, zlecenie, firma i opinie, kampania, operacje panelu i instalacja z ZIP/SQL. Chromium i Firefox w CI, WebKit oraz dostępność mobilna w wydaniu. |
| Bezpieczeństwo | Macierz uprawnień, wstrzyknięcia i znaki, brak ujawnienia prywatnych plików, rate-limit, testy CSP, zgody, polityki. Dependency review, sbom i skan sekretów. Ocena niezależna przed wydaniem. |
| Wydajność | Korpus nieprodukcyjny o docelowym rozmiarze i macierz odczytów, polling, wyświetlenia reklam, zlecenia CRON i obrazki. Test najpierw poza kontem użytkowników, sprawdzenie na odpowiadającym pakiecie AZ.pl uzgodnioną intensywnością. |
| Odtwarzanie | Przerwanie FTP/DDL, rollback aplikacji, zgodność mediów i DB, prywatność po odtworzeniu, uzgodnienie zaległych zdarzeń płatności, ponowne odpalenie CRON. |

## Budżety początkowe do potwierdzenia

- p75 z rzeczywistego ruchu mobilnego w układzie bez reklamy oraz z nią: LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1. Przy niskiej próbie raportować wyniki pomiarów laboratoryjnych oddzielnie. CSS i JS pierwszej ścieżki ≤ 200 KiB gzip, zdjęcie LCP ≤ 220 KiB dla właściwej rozdzielczości.
- W kontrolowanej próbie o uzgodnionym profilu danych wyszukiwanie p95 ≤ 800 ms serwera, odpytywanie wątku przy braku zmian ≤ 300 ms, odsetek błędów serwera < 1%. Zapytania per wynik nie rosną wraz z liczbą kart. Sprawdzić przykładowo 50 tys. aktywnych ofert i wielkość indeksu w granicach miejsca.
- Przy 5-minutowym CRON i normalnym profilu obciążenia pierwsza próba priorytetowego zadania w dwóch cyklach, p95 ≤ 10 minut. Żądanie potwierdzenia webhooka po trwałym przyjęciu i wg wymogów PSP, pomiar trzech cykli po restarcie i test odrobienia zaległości. Równoległy worker według limitu hosta, startowo 1. Monitoruj DB connections, RAM, CPU, błędy, dysk, liczbę inode, free tier SMTP i czas do użycia wyniku.
- Udokumentuj RPO/RTO na próbie odtworzenia. Cele początkowe to RPO 24 h i RTO 4 h z krótszą ścieżką zabezpieczenia operacji finansowych i możliwością uzgodnienia z PSP. Dopasować do roli i potrzeb po zatwierdzeniu.

## Zasady sprawozdania

Do CRON i hostingu podać wersje HTTP/CLI, plan, instrukcję, rzeczywiste wyniki i niedostępne próby. Do każdego etapu dołączyć środowisko, polecenia, liczbę zakończonych, nieudanych i pominiętych testów, ścieżki artefaktów, zgłoszone odstępstwa i decyzję właściciela. Wyniki z fixture i sandboxów identyfikować jako kontrolowane. [Odbiór](ACCEPTANCE_CRITERIA.md)

## Uruchomienie fundamentu Etapu 03

`npm ci`, `npm --prefix portal ci`, `npx playwright install chromium` i `bash scripts/stage03.sh`. Docker uruchamia rzeczywiste PHP 8.4 z Apache i MySQL 8.4 w sieci przeznaczonej na test. Bazy i konta są tworzone tylko w tej sieci. PHPUnit ma blokadę przed migracją czyszczącą poza `wu_foundation_test`. Lokalnie można ustawić `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH` oraz alternatywne `STAGE03_HTTP_PORT` i `STAGE03_HTTPS_PORT`.

CI sprawdza Composer, PHP lint, Pint, Larastan, PHPUnit, rzeczywiste migracje, kolejkę, audyty obu drzew zależności, kompilację i weryfikację ZIP po rozpakowaniu. Próba HTTP sprawdza przekierowania, podstawowy zestaw plików prywatnych, nagłówki i ciasteczka. Narzędzie diagnostyczne jest sprawdzane po HTTPS z weryfikacją lokalnego certyfikatu, a potem usuwane w scenariuszu testowym. Playwright uruchamia próbę dostępności, panelu filtrów i budżetu z zainstalowanej paczki. Osobny workflow zachowuje macierz 116 testów prototypów. [Audyt Etapu 03](AUDYT_ETAPU_03.md)

Chromium sprawdza główną, kategorie, puste wyniki i 404 przy szerokości 390, 768 i 1440 px. Po teście czystej instalacji skrypt dodaje rekord do odizolowanej bazy i tworzy w tymczasowym katalogu sesję dla testów panelu. E2E przechodzi z wyniku do karty oferty oraz z pulpitu do ustawień. Wsparcie testowej sesji istnieje wyłącznie w skrypcie uruchomieniowym. [Zrzuty](../artifacts/foundation/README.md)

## Uruchomienie Etapu 04

Skrypt `scripts/stage04.sh` jest dostępny na historycznym commicie `445c9e0`. Poprzedni przebieg Etapu 03 pozostaje odtwarzalny z commitu `d70f496`. Skrypt Etapu 04 zachowuje kontrolę Apache, bezpieczeństwa plików, katalogu, dostępności, budżetu i prywatnego CRON. Dodatkowo buduje czystą instalację i odrębną bazę aktualizacji zawierającą dane Etapu 03. W testach PHP bieżący schemat ładuje MySQL, a Google ma kontrolowane odpowiedzi dostawcy.

Przeglądarka korzysta z lokalnego HTTPS ograniczonego do certyfikatu testowego. Próba SMTP używa kolejki i Mailpit, a formularze sprawdzane są od 320 px. Zrzuty są wykonywane z uruchomionego ZIP. Zestaw kont obejmuje rzeczywiste działania w przeglądarce i potwierdzanie wiadomości z izolowanego serwera. CI utrzymuje osobno 116 testów prototypów. [Audyt](AUDYT_ETAPU_04.md)

## Uruchomienie Etapu 05

Z katalogu repozytorium wykonaj `npm ci`, `npm --prefix portal ci`, `npx playwright install chromium` oraz `bash scripts/stage05.sh`. Testuje się aplikację i ZIP na Dockerze z Apache oraz PHP 8.4. Przebieg wykonuje osobne migracje, czysty import oraz aktualizację kopii bazy Etapu 04 na MySQL 8.0 i 8.4. Import klientem MySQL odtwarza wykonanie pliku SQL w phpMyAdmin. Test HTTPS działa pod rzeczywistą ścieżką `/ogloszenia/`.

PHPUnit testuje stan i uprawnienia, limity, atrybuty, pieniądze, media, rewizje, SEO, statystyki, zgłoszenia i import. Playwright przesyła zdjęcia, otrzymuje pocztę SMTP, moderuje w panelu i przechodzi cykl oferty konta prywatnego oraz firmowego. Kontrola widoków mierzy przepełnienia i wykonuje axe z regułami A/AA. W pierwszej ścieżce test klawiszem Escape zamyka galerię. Konieczny pozostaje pełny audyt dostępności na rzeczywistych urządzeniach i czytnikach ekranu.

`scripts/measure-listings.php` służy wyłącznie izolowanej bazie testowej o nazwie `wu05_benchmark`. Po migracji i seedowaniu pustej bazy przygotowuje zestawy 10 tys. i 100 tys. rekordów, a następnie mierzy odczyty przez jądro HTTP Laravel. Szczegóły metody, wyniki i ograniczenia są w audycie. [Audyt Etapu 05](AUDYT_ETAPU_05.md) · [Zrzuty](../artifacts/listings/README.md)

## Uruchomienie Etapu 06

Na historycznym commicie `30f89346`, po instalacji npm i Chromium, uruchom `bash scripts/stage06.sh`. Skrypt powtarza wcześniejsze kontrole i dodaje import Etapu 05, aktualizację na MySQL 8.0 i 8.4, testy katalogu, geograficzne odczyty i benchmark. Historyczny przebieg Etapu 05 jest dostępny z commitu `19d4e49`.

Playwright testuje mieszkanie, samochód, promień, mapę w przypadku awarii kafelków, konfigurację kategorii i powiadomienie SMTP. Zrzuty są pomiarami widoków od 320 do 1920 px, a axe i klawiatura pozostają częścią automatycznej próby. [Audyt](AUDYT_ETAPU_06.md) · [Benchmark](SEARCH_BENCHMARK.md)

## Uruchomienie Etapu 07

Historyczny przebieg `bash scripts/stage07.sh` i jego wyniki `test-results-stage07/` dotyczą commitu `2f3c61e1`. Bieżący przebieg zachowuje te kontrole i dodaje Etap 08. GitHub Actions uruchamia również osobny workflow prototypów A–D i audyty zależności.

Najnowsze kontrole obejmują instalację i aktualizację SQL na MySQL 8.0 i 8.4. Playwright otwiera rozpakowaną paczkę na Apache pod `/ogloszenia/`, używa oddzielnych sesji kupującego, ogłoszeniodawcy, osoby spoza wątku i moderatora. Symuluje utratę odpowiedzi po zapisaniu wiadomości, odmowę połączenia SMTP i wznowienie CRON bez PCNTL. Sprawdza status odczytu, ilość e-maili w Mailpit, uprawnienia do zdjęć, CSRF, stan po blokadzie, zrzuty z Chromium i automatyczne reguły dostępności. PHPUnit obejmuje dodatkowo reguły transakcji, retencję, wyszukiwanie, aktualizowanie preferencji oraz deduplikację.

`scripts/measure-messaging.php` używa bazy `wu07_benchmark`. Pomiary 10 tys. i 100 tys. działają w zwykłym przebiegu, a milion przez `WU07_BENCH_LARGE=1` w oddzielnej próbie. [Benchmark](MESSAGING_BENCHMARK.md) · [Wyniki Etapu 07](AUDYT_ETAPU_07.md)

## Etap 08 · Katalog firm

Historyczny przebieg `scripts/stage08.sh` jest dostępny w zweryfikowanym commicie `74ecacc671cbc8037e543e795e4ad5eb23be141c`. Zawiera kontrole poprzednich etapów i import aktualizacji SQL na kopii Etapu 07. Sprawdza zachowanie konta, danych firmowych, oferty, rozmowy i załącznika. Sprawdza pustą instalację w MySQL 8.0 i 8.4.

Nowe testy PHPUnit wykonują ścieżki publikacji, weryfikacji i transferu, moderacji opinii, odczytu zasobów, uprawnień i statystyk. Pięć przepływów Playwright używa aplikacji uruchomionej z ZIP pod Apache i `/ogloszenia/`. Sprawdza rejestrację, wyszukiwanie na zatwierdzonych transakcjach, pocztę z Mailpit, pracowników, opinie i pakiety. Zrzuty są generowane przez przeglądarkę po testach axe i kontroli przewijania poziomego.

[Raport](AUDYT_ETAPU_08.md) · [Benchmark](COMPANY_BENCHMARK.md) · [Galeria](../artifacts/companies/README.md)

## Etap 09

Aktualny przebieg uruchamia `bash scripts/stage10.sh`. Zachowuje wcześniejsze testy i dodaje migrację Etapu 08 do 09 na MySQL 8.0 i 8.4, próby dostępu do cudzych ofert i zdjęć, transakcje o ostatni kredyt oraz badanie dostępności i responsywności interfejsu.

`ServiceRequestsTest` obejmuje szkic i współbieżność wersji, zatwierdzenie, zakres publiczny, dopasowania, wersje ofert, wybór, opinię po potwierdzeniu, dostęp do kontaktu, delegację i reklamację. Wykonanie w przeglądarce zapisuje PNG do artefaktu **galeria-etap-09**. [Protokół pomiaru](REQUEST_BENCHMARK.md) · [Raport](AUDYT_ETAPU_09.md)

## Etap 10

`bash scripts/stage10.sh` uruchamia poprzedni zestaw oraz testy modułu finansowego. Próby obejmują kontrakty HTTP P24, PayU i KSeF, testową wpłatę, autoryzację PDF, podpisy, przekroczenie salda zwrotu, wznowienie nadawania uprawnień, korekty, import SQL Etapu 09 i kontrolę ZIP. Playwright sprawdza realnie wykonaną instalację w HTTPS z odseparowanym testowym operatorem i osobną bazą. Rzeczywiste próby operatorów mają odrębną procedurę.

[Wyniki](AUDYT_ETAPU_10.md) · [Benchmark](PAYMENT_BENCHMARK.md) · [KSeF TEST](KSEF_TESTING.md)

## Etap 11 · monetyzacja

Etap 11 miał odrębny skrypt, a bieżące polecenie uruchomienia znajduje się w sekcji Etapu 12. Weryfikuje zachowanie danych Etapu 10, instalację z paczki, moduł monetyzacji, testy dostępności i osobny pomiar 500 tys. zamówień. Wcześniejsze etapy pozostają w regresji. [Audyt](AUDYT_ETAPU_11.md)

## Etap 12 · instalacja i regresja

Uruchom bash scripts/stage12.sh. CI zachowuje testy A–D oraz etapy od instalatora do monetyzacji. Nowy zakres obejmuje migrację Etapu 11, checkout bezpośredni, akceptację, akces do materiałów, konkurencyjne rezerwacje, limit emisji i galerię. Zachowane wyniki i ograniczenia są w audycie. [Audyt](AUDYT_ETAPU_12.md) [Pomiary](AD_BENCHMARK.md)
