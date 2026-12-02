# Strategia testów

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
