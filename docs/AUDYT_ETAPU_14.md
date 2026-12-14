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

## Etap 14 FIX

Poprawki rozwijają zweryfikowany commit `f866650c96663f6d6376a8a60afb5c8a821e052a` na tej samej gałęzi Draft PR #14. Obejmują zbiorczą zmianę kategorii, widoczność opłaconych ofert, zgłoszenia pomocy i podejrzane rejestracje, historię kolejek oraz projekcję audytu. Macierz łączy wymagania Etapu 14 i FIX z testami aplikacji, obiegami przeglądarkowymi i próbami paczki. Raport benchmarku w artefaktach porównuje także koszty widoków pomocy, rejestracji, kolejki i audytu.

- Zgodne przeniesienia zapisują poprzednią migawkę i aktualizują indeks. Każda partia zawiera listę decyzji i powodów pominięcia.
- Widoczność, moderacja, kwalifikacja reklamowa i harmonogram płatny mają odrębne kontrole. Raport testowy porównuje wcześniejsze zamówienie, fakturę i daty promocji.
- Gość potwierdza zgłoszenie e-mailem i uzyskuje dostęp do własnej korespondencji. Pracownicy widzą notatki wewnętrzne przez własną bramkę.
- Dziennik kolejki utrwala stany i czasy, a audyt czyta zdarzenia z dozwolonych źródeł. Moderacja ma zakres właściwy dla decyzji contentowych.
- Paczka obejmuje świeże instalacje Warszawy i Ostrołęki oraz aktualizacje Etapu 13.3 i Etapu 14 do FIX.

[Macierz odbioru](STAGE_14_ACCEPTANCE_MATRIX.md) · [Benchmark](ADMIN_BENCHMARK.md) · [Instrukcja aktualizacji](UPGRADE_STAGE_14_FIX.md)

## Ograniczenia i decyzje wdrożeniowe

Pełny odbiór produkcyjny wymaga prób na rzeczywistym pakiecie AZ.pl oraz ustalenia migracji istniejącego Xostroleka.pl. Zaksięgowanie zmian finansowych, migracja istniejącego serwisu i przyjęcie polityk retencji pozostają decyzjami właściciela. Zakres starszych dzienników odzwierciedla dane utrwalane przez ich wersje. [Otwarte wymagania](TECHNICAL_DEBT.md)

Weryfikacja wydania korzystała z instalacji próbnych. Szczegóły blokad przy wdrożeniu i obsługi produkcyjnej opisują procedury instalacji, kopii, CRON i aktywacji integracji. [Instalacja](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Kopie](BACKUP_AND_RECOVERY.md) · [Plan Ostrołęki](XOSTROLEKA_ADAPTATION_PLAN.md)
