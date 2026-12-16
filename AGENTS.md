# Instrukcje dla agentów Warszawa Usługi

- Pracuj w istniejącym klonie i realizuj wyłącznie uzgodniony etap z [harmonogramu](docs/ROADMAP.md). Koncepcja D · Warsaw Marketplace Premium została zaakceptowana jako baza Etapu 03 (PR #1, commit `c6fd917`). Zachowuj prototypy A–D. Buduj i testuj fundament na Apache i MySQL. Zgodność faktycznego pakietu AZ.pl jest bramką wdrożenia. [Projekt D](docs/DESIGN_FINAL.md)
- Traktuj [wymagania](docs/REQUIREMENTS.md), [ograniczenia AZ.pl](docs/HOSTING_AZ_PL.md) i [kryteria odbioru](docs/ACCEPTANCE_CRITERIA.md) jako obowiązujące. Aktualizuj dokumentację powiązaną ze zmianą i dopisuj wykonane kontrole do [statusu](docs/PROJECT_STATUS.md).
- Pierwsze planowane wdrożenie to `https://xostroleka.pl/`. Warszawa Usługi ma osobną instalację pod `https://warszawa-uslugi.pl/ogloszenia/`. Zachowuj odrębne bazy, sesje, klucze i pliki prywatne. Oba profile działają po polsku i rozliczają w PLN. Daty pokazuj w `Europe/Warsaw`, a znaczniki przechowuj w UTC.
- Celuj w najnowszą poprawkę PHP 8.4 i Laravel 13 po potwierdzeniu zgodności AZ.pl oraz w MySQL 8.0+. Buduj zależności i assety w CI. Wydanie musi dać się zainstalować i zaktualizować przez FTP/FTPS oraz phpMyAdmin. Produkcja używa bazy, cache plikowego i krótkiego CRON bez publicznego endpointu.
- W modułach egzekwuj uprawnienia po stronie serwera. Stosuj transakcje, unikalne klucze i idempotencję przy zdarzeniach finansowych, publikacji, limitach i zadaniach. Zapisuj źródło danych raportów. Sekrety i dane klientów trzymaj poza repozytorium i paczkami.
- Przykładowe dane prezentacyjne należą wyłącznie do `prototypes/`. Testy produkcyjnych modułów używają izolowanych fixture i sandboxów integracji. Zachowuj obowiązkowe kontrolki CI i stan istniejących danych. Wdrożenie wymaga jawnego zatwierdzenia.
- Dla fundamentu, kont, ogłoszeń, wyszukiwarki, komunikatora, katalogu firm, giełdy zleceń, modułu finansowego, monetyzacji i reklam uruchom `bash scripts/stage13.sh` po instalacji pakietów npm w katalogu głównym i `portal/`. Zachowuj poprzednie testy oraz próbę importu i aktualizacji na MySQL 8.0 i 8.4. Po zmianie prototypu uruchom `npm test` i odśwież powiązane zrzuty. Raportuj faktyczne testy, ograniczenia i decyzje do akceptacji. Dokumenty prawne wymagają weryfikacji przed publikacją.

- Dane katalogu uzupełniaj po stabilnych kluczach. Współrzędne publikuj po weryfikacji źródła, a wymagane pochodzenie zapisuj w dokumentacji. Testowe dane do pomiarów muszą pozostać w izolowanej bazie.

- W katalogu firm utrzymuj osobne wersje szkicu i publikacji. Kontroluj role w kontekście firmy, oddzielaj weryfikację, reputację i uprawnienia pakietu oraz zachowuj istniejącą kartę rejestrową podczas aktualizacji.

## Giełda zleceń

Publiczne zapytania czytają tylko zatwierdzoną projekcję. Przed zmianą odczytu oferty, zdjęcia lub kontaktu sprawdź zakres konkretnego zlecenia, firmy, bieżącego właściciela i delegacji. W transakcjach zachowaj kolejność blokad zlecenie, firma, przydział. Dane przykładowe umieszczaj wyłącznie w odizolowanych testach i pomiarach.

## Finanse

Moduł finansowy opiera się na odseparowanych trybach, wersjach cen i sprawdzonych podpisach. CI korzysta z izolowanej bazy i syntetycznych odpowiedzi. Paczka wyłącza rzeczywiste płatności. Dla wdrożenia stosuj kryteria z `docs/PRODUCTION_PAYMENT_CHECKLIST.md`.

## CMS i redakcja

Publiczne odczyty zaczynaj od zatwierdzonej projekcji. Zachowuj historię wersji, zakres uprawnień redakcji, odrębną akceptację dokumentów wrażliwych i prawa do materiałów. Dane demonstracyjne oznaczaj w podglądzie i trzymaj poza SQL instalatora. Próby integracji korzystają z wydzielonej bazy, kontrolowanej poczty i zatwierdzonego transportu źródeł. [Macierz](docs/STAGE_15_ACCEPTANCE_MATRIX.md)
