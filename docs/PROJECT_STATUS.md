# Status projektu

## Etap 14 FIX · Domknięcie administracji

Draft PR #14 obejmuje kontrolowane przenoszenie ofert, obsługę opłaconych publikacji, centrum pomocy, sprawy rejestracji, historię zadań i wspólny audyt. Pakiet zawiera SQL aktualizacji z Etapu 13.3 i 14 oraz dwie osobne konfiguracje instalacyjne. Obiegi i zestawy testów są opisane w macierzy. Produkcyjne AZ.pl i zatwierdzenie integracji pozostają odrębnymi bramkami.

[Macierz](STAGE_14_ACCEPTANCE_MATRIX.md) · [Audyt](AUDYT_ETAPU_14.md) · [Aktualizacja](UPGRADE_STAGE_14_FIX.md) · [Draft PR #14](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/14)

## Etap 14 · Centralny panel Premium

Praca bazuje na commicie `9e37451052613771130af9d70237974278594cfa` Etapu 13.3 i jest w przeglądzie w Draft PR #14. Oba profile działają w niezależnych instalacjach Apache i MySQL. Zmiany obejmują centralny pulpit, operacje i wyszukiwanie, wersjonowanie wyglądu, menu, media, kontrolowane operacje zbiorcze oraz diagnostykę, konserwację, kolejkę, kopie i audyt. Benchmark pełnego zbioru dał p95 137,50 ms dla 30 dni przy zimnym cache aplikacji i gotowych agregatach.

[Audyt Etapu 14](AUDYT_ETAPU_14.md) · [Instalacja](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Aktualizacja](UPGRADE_STAGE_13_TO_14.md) · [Draft PR #14](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/14)

## Raport Etapu 01

2 grudnia 2026. Dokumentacja i koncepcje gotowe do przeglądu właściciela. Stan początkowy to pusty checkout w `warszawa-ogloszenia`. Zakres wykonania objął projekt architektury i samodzielny podgląd prototypów. Fundament Laravel przewidziano w Etapie 03.

## Dostarczone pliki

| Element | Pliki |
|---|---|
| Instrukcje i pełny projekt | [AGENTS.md](../AGENTS.md), [README.md](../README.md), 19 dokumentów projektu, w tym [wymagania](REQUIREMENTS.md), [architektura](ARCHITECTURE.md), [model danych](DATABASE.md), [profil AZ.pl](HOSTING_AZ_PL.md) i [23 etapy](ROADMAP.md). |
| Koncepcje | [Przełącznik](../prototypes/index.html), [A · Modern Marketplace](../prototypes/concept-a/index.html), [B · Metropolitan Warsaw](../prototypes/concept-b/index.html) i [C · Commercial Premium](../prototypes/concept-c/index.html). Każda zawiera osobny logotyp SVG, trzy widoki, motyw i układ strony głównej. |
| Materiały | Lokalne WebP, SVG, WOFF2 i licencje w `prototypes/shared/`, szczegóły w [opisie projektu wizualnego](DESIGN_SYSTEM.md). |
| Narzędzia | [Serwer podglądu](../scripts/serve.mjs), [konfiguracja Playwright](../playwright.config.js), [testy ścieżek](../tests/prototypes.spec.js), [testy rozdzielczości i zrzutów](../tests/screenshots.spec.js) oraz [workflow](../.github/workflows/prototypes.yml). |
| Artefakty | 36 zrzutów rozdzielczości 1440 × 1000, 1920 × 1080, 768 × 1024 i 390 × 844 i 3 zrzuty całych stron głównych w [artifacts/screenshots](../artifacts/screenshots/). |

[Pełna główna A](../artifacts/screenshots/concept-a-home-full.png) · [Pełna główna B](../artifacts/screenshots/concept-b-home-full.png) · [Pełna główna C](../artifacts/screenshots/concept-c-home-full.png)

## Weryfikacja wykonana

Node.js 24.22.3, Playwright 1.65.2, axe-core/playwright 4.12.1, Chromium 156.0.8078.79, serwer lokalny pod `/ogloszenia/`. Instalację zależności powtórzono z `package-lock.json`. [Instrukcja uruchomienia](../README.md)

| Kontrola | Wynik |
|---|---|
| `CI=true PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH=/usr/bin/chromium npm test -- --reporter=list` | 64 zaliczone w 40,3 s, 0 nieudanych, 0 pominiętych. |
| Ścieżki i semantyka | 19 testów zachowań, w tym przełącznik, sekcje, wyszukiwanie i filtry, sort, galeria, obserwowanie, menu mobilne, focus dialogu i stan pusty. |
| Dostępność automatyczna | 9 kontroli axe WCAG 2.0/2.1 A/AA, bez naruszeń w badanych stanach. |
| Widoki i bitmapy | 36 przypadków, wszystkie zasoby lokalne się wczytały, bez błędów konsoli i poziomego przepełnienia strony w macierzy. Zapisano 39 PNG i sprawdzono ich rozmiary. |
| Przegląd wzrokowy | Sprawdzono kompozycje i odstępy na desktopie, tablecie i mobile. Poprawiono pełną widoczność pola lokalizacji na tablecie, łączenie tekstu reklamy C i położenie akcji pod galerią B. |
| Workflow i zależności | Sprawdzono strukturę YAML i istnienie wskazanych wersji akcji. Audyt npm nie zgłosił podatności. Przebieg GitHub Actions oczekuje na gałąź zdalną i PR. |

## Decyzje i ograniczenia

- Modularny Laravel 13 z PHP 8.4 po potwierdzeniu zgodności AZ.pl, Blade/Tailwind/Alpine i MySQL 8.0+. Kolejki bazodanowe, CRON z krótkimi partiami, plikowy cache, SMTP i polling wiadomości. Node.js i Composer pracują w CI. Paczka ZIP/SQL jest przewidziana w Etapie 22. [Architektura](ARCHITECTURE.md)
- Granice publiczne i prywatne oraz prefiks obowiązują dla routingu, assetów, sesji, webhooków, sitemap i PWA. Reguła robots domeny oraz sposób uruchomienia CRON na AZ.pl wymagają sprawdzenia. [Wdrożenie](DEPLOYMENT.md)
- Domeny oficjalnej pomocy AZ.pl zwróciły `CONNECT 403` z proxy środowiska. W szkicu środowiska Codex zapisano propozycję dopuszczenia `az.pl` i `pomoc.az.pl`. Dokument [HOSTING_AZ_PL](HOSTING_AZ_PL.md) rozróżnia wymagania przekazane przez właściciela, założenia projektowe i pozycje do potwierdzenia po uzyskaniu dostępu oraz na wybranym pakiecie. Testy produkcyjnych parametrów hostingu, integracji i instalacji są zaplanowane w dalszych etapach.
- Zarządzany Chromium blokuje schemat `file://` przez politykę środowiska. Weryfikacja i instrukcja podglądu korzystają z lokalnego HTTP. W Etapie 01 wykonano testy w Chromium. Testy Firefox i WebKit zaplanowano w [strategii](TESTING.md).
- Zmiany do PR przygotowano na lokalnej gałęzi `etap-01/prototypy-i-architektura` ze wspólną podstawą `main`. Odczyt `origin` zakończył się poprawnie i zwrócił pustą listę referencji. Zdalny PR będzie możliwy po publikacji obu gałęzi.

## Do zatwierdzenia i następny etap

1. Właściciel wybiera A, B lub C oraz zatwierdza priorytet zdjęcia, oprawę cennika i zagęszczenie reklamy.
2. Etap 02 zamienia wybraną koncepcję w jeden system tokenów i komponentów, dopracowuje stany adaptacyjne, dostępność, tabele, formularze i sloty reklamowe oraz definiuje odbiór komponentów dla Blade/Tailwind.
3. Przed wdrożeniem na AZ.pl potwierdzić oficjalne reguły i wynik diagnostyki pakietu, zwłaszcza zgodność PHP i MySQL, izolację katalogów, rewrite i prywatny CRON. Przed wydaniem tekstów prawnych i aktywacją integracji potrzebne są właściwe akceptacje.

[Plan i warunki odbioru](ACCEPTANCE_CRITERIA.md)

## Audyt po pierwszym wydaniu dokumentacji

[Audyt Etapu 01](AUDYT_ETAPU_01.md) dokumentuje drugą weryfikację, poprawki, aktualny wynik 69 testów i decyzje potrzebne do rozpoczęcia Etapu 02.

## Etap 02 · Warsaw Marketplace Premium

Właściciel zlecił opracowanie odrębnej koncepcji D. Prototyp, komponenty i macierz 40 widoków są dostępne do przeglądu. Ostatni przebieg PR #1 dla zaakceptowanego później commitu `c6fd917` zaliczył 116 testów. [Projekt D](DESIGN_FINAL.md) · [Zrzuty](../artifacts/design-final/README.md) · [Audyt Etapu 02](AUDYT_ETAPU_02.md) · [GitHub Actions](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/runs/46795507646)

## Etap 03 · Fundament aplikacji

Właściciel zaakceptował koncepcję D i commit `c6fd917` jako bazę. Etap 03 jest na osobnej gałęzi. Kod Laravel, migracje, layouty Blade i pakiet testowy są odrębne od prototypów. Oficjalna dokumentacja AZ.pl pozostaje za blokadą proxy, a zgodność rzeczywistego pakietu wymaga testu kontrolowanego przed wdrożeniem. [Audyt](AUDYT_ETAPU_03.md) · [Instalacja testowa](INSTALLATION_AZ_PL.md)

## Etap 04 · Konta i uprawnienia

Prace są na gałęzi `etap-04/konta-i-uprawnienia` opartej na PR #2 i commicie `d70f496`. Fundament kont obejmuje uwierzytelnianie, 2FA, uprawnienia, sesje, profil użytkownika i firmy oraz panel administracyjny. Paczka rozszerza instalację o SQL aktualizacji i bezpieczną inicjalizację superadministratora. Potwierdzenie konkretnego hostingu i zewnętrznych usług pozostaje warunkiem wdrożenia. [Audyt](AUDYT_ETAPU_04.md) · [Zrzuty](../artifacts/accounts/README.md)

## Etap 05 · System ogłoszeń

Gałąź `etap-05/system-ogloszeniowy` bazuje na commicie `445c9e0` z PR #3. Aplikacja zawiera kreator i politykę publikacji, zdjęcia, moderację, ulubione, kontakt, zgłoszenia, statystyki oraz import i eksport. Próba wydania korzysta z osobnych baz MySQL 8.0 i 8.4 oraz z aplikacji rozpakowanej pod `/ogloszenia/`. Stan produkcji zależy od próby na rzeczywistym pakiecie AZ.pl. [Audyt Etapu 05](AUDYT_ETAPU_05.md) · [Paczka](DEPLOYMENT.md#paczka-etapu-05) · [Zrzuty](../artifacts/listings/README.md)

## Etap 06 · Katalog i wyszukiwanie

Gałąź `etap-06/kategorie-lokalizacje-wyszukiwarka` bazuje na zweryfikowanym PR #4. Katalog ma źródła referencyjne, a wyszukiwarka korzysta z MySQL i tych samych warunków dla listy, mapy i alertu. Odbiór obejmuje ZIP pod `/ogloszenia/`, pomiary obciążenia i zrzuty widoków. [Audyt](AUDYT_ETAPU_06.md) · [Źródła](LOCATION_DATA_SOURCES.md)

## Etap 07 · Komunikator i powiadomienia

Etap bazuje na commicie `30f89346c4b70255e0306de5610a218631c48b49` z PR #5. Obejmuje komunikator ogłoszeń, prywatne zdjęcia, narzędzia firmowe, powiadomienia i audytowaną administrację. Próby aktualizacji i wydajności dokumentują oddzielne raporty. Wdrożenie wymaga potwierdzenia warunków rzeczywistej usługi AZ.pl, a problemy katalogu i wyszukiwarki trafiają do rejestru przed publikacją. [Audyt](AUDYT_ETAPU_07.md) · [Pomiary](MESSAGING_BENCHMARK.md) · [Dług techniczny](TECHNICAL_DEBT.md)

## Etap 08 · Katalog firm i opinie

Prace oparto na PR #6 i commicie `2f3c61e1a82f73b756c310425649f696f8c8cede`. Zakres obejmuje katalog, wizytówki, zespół, weryfikację, opinie, zapytania i pakiety nadawane ręcznie. Wyniki, zakres potwierdzony w testach i otwarte ograniczenia znajdują się w audycie Etapu 08. [Audyt](AUDYT_ETAPU_08.md)

## Etap 09 · weryfikacja

Gałąź `etap-09-gielda-zlecen` rozwija stan PR #7. Pakiet obejmuje giełdę, kreator, oferty, wybór, obsługę kontaktów, próby aktualizacji i galerię. Stan kontroli do odbioru zapisany jest w raporcie i przebiegu GitHub Actions. [Audyt](AUDYT_ETAPU_09.md)

## Etap 10 · płatności i rozliczenia

Gałąź `etap-10-platnosci-fakturowanie` powstała z `cf454dfc519d68115a719c629a0ad743f863f996`, sprawdzonego stanu PR #8. Moduł obejmuje sprzedaż usług portalu, płatności, dokumenty i rozliczenia. Płatności w paczce pozostają wyłączone. Aktualny status odbioru technicznego i gotowości integracji zawiera audyt.

[Audyt Etapu 10](AUDYT_ETAPU_10.md) · [Warunki aktywacji](PRODUCTION_PAYMENT_CHECKLIST.md)

## Etap 11 · monetyzacja

Katalog Etapu 11, uprawnienia, emisja i raporty podlegają odbiorowi w osobnym PR. Produkcyjne opłaty, automatyczna cykliczność, AdSense i próbne warunki wymagają odpowiednich decyzji i prób. [Audyt](AUDYT_ETAPU_11.md)

## Etap 12 · system reklamowy

Zakres techniczny i stan weryfikacji odnotowano w audycie Etapu 12. Aktywacja produkcyjna ma otwarte bramki hostingu, operatorów płatności, regulaminów i ochrony prywatności. [Audyt](AUDYT_ETAPU_12.md) [Bramki produkcji](PRODUCTION_PAYMENT_CHECKLIST.md)

## Etap 13 · AdSense i CMP

Odtworzenie na bazie PR #11 i commitu 73f8f05 obejmuje kwalifikację 25 powierzchni, centrum prywatności, panel AdSense, raporty i retencję zdarzeń. Podgląd Laravel korzysta z osobnej bazy demonstracyjnej. Stan odbioru i ograniczenia udokumentowano w audycie. [Audyt](AUDYT_ETAPU_13.md) · [AdSense](ADSENSE.md) · [CMP](CMP.md)

## Etap 13.3 · Warszawa Usługi Premium

Zaakceptowana koncepcja została wdrożona w istniejących widokach Laravel na gałęzi `etap-13-3-redesign-final`. Podgląd Cloud pokazuje stronę główną, katalogi, oferty i panele z izolowanymi danymi. Administracja obejmuje audytowaną konfigurację wyglądu. Schemat Etapu 13 obsługuje aktualizację plików do 13.3. [Dokumentacja projektu](DESIGN_PREMIUM_FINAL.md) · [Audyt](AUDYT_ETAPU_13_3.md) · [Galeria](../artifacts/stage13-3/README.md) · [Draft PR #13](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13)

12 grudnia 2026. Potwierdzono poprawki zakresów obu biuletynów Packagist i zielony krok Composer na Laravel 13.46.0. Odbiór dopracował czytelność kart firm, odstępy nagłówka i przełączenie nawigacji mobilnej. Sprawdzono liczniki, stany puste oraz czystą instalację aplikacji bez danych demonstracyjnych. [Raport odbioru](AUDYT_ETAPU_13_3.md#kontrola-końcowa-12-grudnia-2026) · [Galeria końcowa](../artifacts/stage13-3/README.md#odbiór-końcowy) · [Kontrole i artefakty PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13/checks)

## Etap 14.1 · Publikacje bez konta

Osobny Draft PR #15 kontynuuje Etap 14 FIX. Dodano jawnego właściciela gościa, potwierdzanie poczty na poziomie publikacji, wspólne kreatory, moderację, prywatne rozmowy, zakup usług publikacyjnych oraz potwierdzane przypisanie do konta. Paczka obsługuje osobne instalacje Warszawy i Ostrołęki.

[Odbiór techniczny](AUDYT_ETAPU_14_1.md) · [Podgląd](STAGE14_1_PREVIEW.md) · [Draft PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/15)

## Etap 15 · CMS i redakcja

Gałąź etap-15-cms-portal-redakcyjny bazuje na odbiorze Etapu 14.1. Wersjonowane publikacje, redakcyjna projekcja publiczna, zgody newslettera, tematy z RSS oraz szkice z API korzystają z osobnej konfiguracji każdej instalacji. Status kontroli i ograniczenia są przypisane do raportu odbioru. [Audyt](AUDYT_ETAPU_15.md)

Kod odzyskano na istniejącym Draft PR #16. Nowe stanowisko uruchamia Warszawę pod prefiksem /ogloszenia/ i Ostrołękę w katalogu głównym. Regresja publikacji gościnnych objęła 28 rzeczywistych obiegów. Pomiar na 500 tys. ogłoszeń i 500 tys. zleceń dał p95 kontroli limitów 53,192 ms. [Podglądy](STAGE15_PREVIEW.md) · [Benchmark](CMS_BENCHMARK.md) · [Draft PR #16](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/16)
