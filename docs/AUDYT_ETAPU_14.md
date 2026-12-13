# Odbiór techniczny Etapu 14

Praca bazuje na commicie `9e37451052613771130af9d70237974278594cfa` Etapu 13.3. Xostroleka.pl to pierwsze planowane wdrożenie produkcyjne. Wydanie zawiera profile Ostrołęki w katalogu głównym i Warszawy pod `/ogloszenia/`. Obie próby Apache korzystają z odrębnych baz, kont, sesji i zasobów prywatnych. [Draft PR #14](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/14)

## Zakres działających zmian

- Centralny layout administracji, nawigacja według ról, wyszukiwarka z kontrolą zakresu, rzeczywiste statystyki i raporty.
- Centrum operacyjne nad istniejącymi kolejkami, przypisania, terminy i historia opracowania. Decyzje publikacji i rozliczenia pozostają w modułach dziedzinowych.
- Wersjonowany wygląd, szkice, prywatny podgląd, publikacja i przywracanie. Konfigurator sekcji, menu i biblioteka obrazów WebP.
- Filtry ogłoszeń, podgląd i sprawdzenie uprawnień przy operacji zbiorczej, skutki zmian w drzewie, zatwierdzany import lokalizacji CSV i JSON.
- Diagnostyka, historia CRON, kontrolowane ponowienie zadania kontrolnego, konserwacja HTTP 503, rejestr kopii, filtrowanie i eksport audytu.
- SQL czystej instalacji obu profili i migracja Warszawy, która zachowuje rejestry finansowe, zgody i historię kampanii. [Dane](DATABASE.md) · [Aktualizacja](UPGRADE_STAGE_13_TO_14.md)

## Weryfikacja

Lokalny PHPUnit na MySQL 8.4 przeszedł 118 testów i 1644 asercje. Larastan i Pint sprawdzają pliki aplikacji. Próba Playwright z dwuetapowym logowaniem objęła 59 rzeczywistych zrzutów z obu instalacji, w tym pulpity, centrum operacyjne, podgląd publiczny, wygląd, finanse i widoki mobilne. W sprawdzanych widokach zasoby CSS, JavaScript, WebP, SVG i WOFF2 zwracały 200. Ręczny przegląd porównał widok panoramy, przyciski Premium, karty oraz nawigację mobilną. GitHub Actions publikuje wyniki regresji, pakiet, SQL, sumy, benchmarki i galerię. [Bieżące kontrole PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/14/checks)

Benchmark na pełnym zbiorze syntetycznym dał p95 137,50 ms przy zimnym cache aplikacji i gotowych agregatach dla 30 dni. Liczniki są przygotowywane w krótkich partiach. Kontrola wykazała zgodność agregatów finansowych i własnych reklam ze źródłami. [Wyniki pomiaru](ADMIN_BENCHMARK.md)

## Ograniczenia i decyzje wdrożeniowe

Pełny odbiór produkcyjny wymaga prób na rzeczywistym pakiecie AZ.pl oraz ustalenia migracji istniejącego Xostroleka.pl. Panel korzysta z istniejących dzienników finansów, reklam i moderacji obok nowego dziennika centralnego. Nie wszystkie scenariusze Etapu 14 otrzymały osobną automatyzację E2E. [Otwarte wymagania](TECHNICAL_DEBT.md)

Weryfikacja wydania korzystała z instalacji próbnych. Szczegóły blokad przy wdrożeniu i obsługi produkcyjnej opisują procedury instalacji, kopii, CRON i aktywacji integracji. [Instalacja](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Kopie](BACKUP_AND_RECOVERY.md) · [Plan Ostrołęki](XOSTROLEKA_ADAPTATION_PLAN.md)
