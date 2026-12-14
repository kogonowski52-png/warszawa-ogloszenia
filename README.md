# Marketplace Premium Engine

Silnik lokalnych ogłoszeń, katalogu firm i giełdy zleceń. Pierwsze planowane wdrożenie to `https://xostroleka.pl/`. Warszawa Usługi będzie osobną instalacją pod `https://warszawa-uslugi.pl/ogloszenia/`. Repozytorium obejmuje wspólną aplikację Laravel w `portal/` i prototypy A–D. [Profile portalu](docs/PORTAL_PROFILES.md) · [Konfiguracja instalacji](docs/PORTAL_CONFIGURATION.md)

## Administracja i dwa profile · Etap 14

Panel centralny łączy rzeczywisty pulpit, wyszukiwanie administracyjne, kolejki moderacji, wersjonowany wygląd, konfigurator sekcji i menu, bibliotekę mediów oraz stan techniczny instalacji. Panel korzysta z uprawnień, dzienników i reguł działania istniejących modułów. [Panel](docs/ADMIN_PANEL.md) · [Architektura instalacji](docs/MULTI_INSTALLATION_ARCHITECTURE.md) · [Procedura podglądu](docs/STAGE14_PREVIEW.md) · [Odbiór techniczny](docs/AUDYT_ETAPU_14.md)

## Katalog firm, wizytówki i opinie · Etap 08

Pod `/ogloszenia/firmy` portal udostępnia katalog z wyszukiwaniem, wizytówkami i opiniami klientów. Panel biznesowy korzysta z istniejących kont przedsiębiorców oraz komunikatora. Uprawniony administrator moderuje treść i przyznaje czasowe pakiety.

[Katalog firm](docs/COMPANY_DIRECTORY.md) · [Audyt Etapu 08](docs/AUDYT_ETAPU_08.md) · [Galeria Etapu 08](artifacts/companies/README.md) · [Aktualizacja](docs/UPGRADE_STAGE_07_TO_08.md)

## Poprzednie etapy aplikacji

[Komunikator](docs/MESSAGING.md) · [Powiadomienia](docs/NOTIFICATIONS.md) · [Audyt Etapu 07](docs/AUDYT_ETAPU_07.md) · [Zrzuty Etapu 07](artifacts/communications/README.md)

[Silnik wyszukiwania](docs/SEARCH_ENGINE.md) · [Audyt Etapu 06](docs/AUDYT_ETAPU_06.md) · [Zrzuty Etapu 06](artifacts/catalog/README.md)

[Ogłoszenia](docs/LISTINGS.md) · [Audyt Etapu 05](docs/AUDYT_ETAPU_05.md) · [Galeria aplikacji](artifacts/listings/README.md) · [Instalacja przez FTPS i phpMyAdmin](docs/INSTALLATION_AZ_PL.md) · [Aktualizacja](docs/UPGRADE_STAGE_05_TO_06.md) · [Diagnostyka](docs/HOSTING_DIAGNOSTICS.md)

[Audyt Etapu 04](docs/AUDYT_ETAPU_04.md) · [Zrzuty kont](artifacts/accounts/README.md) · [Fundament Etapu 03](docs/AUDYT_ETAPU_03.md)

## Koncepcja D · Warsaw Marketplace Premium

Po uruchomieniu `npm run dev` otwórz `http://127.0.0.1:4173/ogloszenia/concept-d/`. Stopka zawiera spis wszystkich 40 widoków, a górny pasek prowadzi do biblioteki komponentów. [Zrzuty](artifacts/design-final/README.md) · [Projekt](docs/DESIGN_FINAL.md) · [Audyt](docs/AUDYT_ETAPU_02.md)

## Archiwum A–C

[Prezentacja A, B i C oraz PNG do pobrania](artifacts/design-review/README.md) obejmuje pełne strony główne na desktopie i telefonie, listy, szczegóły oraz porównanie koncepcji.

W katalogu repozytorium uruchom lokalny serwer Node.js 24. Strona [prototypes/index.html](prototypes/index.html) jest wspólnym przełącznikiem koncepcji.

```bash
npm run dev
```

Na komputerze, na którym uruchomiono polecenie, otwórz `http://127.0.0.1:4173/ogloszenia/`. W Codex Cloud użyj skonfigurowanego podglądu HTTP na porcie 4173 z uruchomionym serwerem `PROTOTYPE_HOST=0.0.0.0 npm run dev`. Playwright używa osobnego portu 4174. Serwer nie potrzebuje bazy, PHP ani zależności npm. Lokalny prefiks odpowiada planowanej ścieżce produkcyjnej.

| Koncepcja | Strona główna | Wyniki | Szczegóły | Pełny zrzut głównej |
|---|---|---|---|---|
| A · Modern Marketplace | [Główna](prototypes/concept-a/index.html) | [Lista](prototypes/concept-a/lista.html) | [Oferta](prototypes/concept-a/ogloszenie.html?id=mieszkanie-powisle) | [Zrzut A](artifacts/screenshots/concept-a-home-full.png) |
| B · Metropolitan Warsaw | [Główna](prototypes/concept-b/index.html) | [Lista](prototypes/concept-b/lista.html) | [Oferta](prototypes/concept-b/ogloszenie.html?id=mieszkanie-powisle) | [Zrzut B](artifacts/screenshots/concept-b-home-full.png) |
| C · Commercial Premium | [Główna](prototypes/concept-c/index.html) | [Lista](prototypes/concept-c/lista.html) | [Oferta](prototypes/concept-c/ogloszenie.html?id=mieszkanie-powisle) | [Zrzut C](artifacts/screenshots/concept-c-home-full.png) |

Wypróbuj wyszukiwanie „powislu” w Śródmieściu, przejdź do mieszkania i zmień zdjęcie. Serce zapisuje ofertę w pamięci przeglądarki. Dane i akcje w oknach dialogowych mają charakter demonstracyjny.

## Testy i zrzuty

```bash
npm ci
npx playwright install chromium
npm test
```

Linux może wymagać też zależności systemowych z `npx playwright install --with-deps chromium`. W środowisku z kompatybilnym Chromium można użyć `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH=/usr/bin/chromium npm test`. Przy katalogu domowym tylko do odczytu podaj cache instalacji przez `npm ci --cache /tmp/warszawa-npm-cache`.

`npm run test:flows` uruchamia testy zachowań i dostępności, a `npm run test:screenshots` odtwarza zrzuty. Wyniki w [artifacts/screenshots/](artifacts/screenshots/) mają nazwy `concept-{a,b,c}-{home,list,detail}-{szerokość}x{wysokość}.png`. Matryca obejmuje 1440 × 1000, 1920 × 1080, 768 × 1024 i 390 × 844. Zrzuty całych stron głównych mają końcówkę `-home-full.png`.

## Dokumentacja

[Audyt Etapu 01](docs/AUDYT_ETAPU_01.md) zawiera macierz wymagań, wyniki ponownego przebiegu, poprawki i warunki przejścia dalej.

- Plan, wymagania, etapy i wyniki [MASTER_PLAN](docs/MASTER_PLAN.md) · [REQUIREMENTS](docs/REQUIREMENTS.md) · [ROADMAP](docs/ROADMAP.md) · [ACCEPTANCE_CRITERIA](docs/ACCEPTANCE_CRITERIA.md) · [PROJECT_STATUS](docs/PROJECT_STATUS.md)
- Stos, dane i hosting [ARCHITECTURE](docs/ARCHITECTURE.md) · [DATABASE](docs/DATABASE.md) · [HOSTING_AZ_PL](docs/HOSTING_AZ_PL.md) · [DEPLOYMENT](docs/DEPLOYMENT.md)
- Projekt, użytkownik i SEO [DESIGN_SYSTEM](docs/DESIGN_SYSTEM.md) · [USER_FLOWS](docs/USER_FLOWS.md) · [CATEGORIES](docs/CATEGORIES.md) · [SEO_STRATEGY](docs/SEO_STRATEGY.md)
- Operacje portalu [MONETIZATION](docs/MONETIZATION.md) · [PAYMENTS](docs/PAYMENTS.md) · [ADVERTISING](docs/ADVERTISING.md) · [ADMIN_PANEL](docs/ADMIN_PANEL.md)
- Jakość i zasady pracy [SECURITY](docs/SECURITY.md) · [TESTING](docs/TESTING.md) · [AGENTS](AGENTS.md)

## Etap 10 · płatności, zamówienia i rozliczenia

```bash
npm ci
npm --prefix portal ci
npx playwright install chromium
bash scripts/stage10.sh
```

Skrypt uruchamia PHP 8.4, Apache i MySQL w odizolowanych kontenerach. Instaluje portal z testowego ZIP pod `/ogloszenia/`. Workflow **Fundament Laravel** zapisuje paczkę z SHA-256, SQL, raporty i zrzuty w artefakcie `warszawa-uslugi-etap-10` oraz galerię `galeria-etap-10` i oddzielny SQL `aktualizacja-etap-09-do-10`. Lokalnie pliki trafiają do `test-results-stage10/`.

Sklep pod `/ogloszenia/sklep` obsługuje własne produkty portalu. Panel klienta łączy historię zamówień z dokumentami, zwrotami i rozliczeniami firmowymi. Domyślna instalacja ma wyłączone płatności. [Płatności](docs/PAYMENTS.md) · [Aktualizacja](docs/UPGRADE_STAGE_09_TO_10.md) · [Audyt](docs/AUDYT_ETAPU_10.md)

## Etap 09 · giełda zleceń

Giełda zleceń ma ścieżkę `/ogloszenia/zlecenia/`. Pozwala przygotować zlecenie, zebrać kosztorysy firm, negocjować i potwierdzić wykonanie. Paczkę testową, `install.sql`, osobny upgrade i galerię Chromium publikuje przebieg **Fundament Laravel**. Instalacja używa FTPS i phpMyAdmin.

[Zakres funkcji](docs/SERVICE_REQUESTS.md) · [Aktualizacja](docs/UPGRADE_STAGE_08_TO_09.md) · [Raport odbioru](docs/AUDYT_ETAPU_09.md)

## Etap 11 · pakiety, abonamenty i promocja

Cennik portalu znajduje się w `/ogloszenia/cennik/`. W zakresie wydania działają płatne publikacje i odnowienia, pule ogłoszeń, promocje, abonamenty ręcznie odnawiane, zestawy, programy opcjonalne i agregaty dzienne do raportów. Nowe produkty i programy wymagają konfiguracji. Produkcyjne płatności są domyślnie wyłączone.

`bash scripts/stage12.sh` buduje testową paczkę AZ.pl, sprawdza aktualizację MySQL 8.0 i 8.4 oraz testuje portal przez HTTPS. Artifacts w GitHub Actions zawierają ZIP, `install.sql`, `upgrade-10-to-11.sql`, pomiary i galerię. Lokalnie wynik trafia do `test-results-stage11/`. [Audyt](docs/AUDYT_ETAPU_11.md) · [Instalacja](docs/INSTALLATION_AZ_PL.md) · [Monetyzacja](docs/MONETIZATION.md)

## Etap 12 · system reklamowy

Oferta reklamowa, panel i kalendarz działają w podkatalogu /ogloszenia/. Kampanie korzystają z istniejącego checkoutu, moderacji i rezerwacji MySQL. Skrypt bash scripts/stage12.sh sprawdza poprzednie etapy i publikuje paczkę, upgrade-11-to-12.sql, galerię oraz pomiary w GitHub Actions. [Reklamy](docs/ADVERTISING.md) [Audyt](docs/AUDYT_ETAPU_12.md)

## Etap 13 · AdSense i centrum prywatności

Zainstaluj zależności przez npm ci w katalogu głównym i portal/, a do regresji Apache i MySQL uruchom bash scripts/stage13.sh. Podgląd Laravel jest dostępny pod /ogloszenia/, a centrum prywatności pod /ogloszenia/prywatnosc. [AdSense](docs/ADSENSE.md) · [CMP](docs/CMP.md) · [Weryfikacja](docs/AUDYT_ETAPU_13.md)
