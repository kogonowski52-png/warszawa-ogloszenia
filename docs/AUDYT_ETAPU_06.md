# Audyt Etapu 06 · Kategorie, lokalizacje i wyszukiwanie

Gałąź `etap-06/kategorie-lokalizacje-wyszukiwarka` bazuje na commicie `19d4e49a5c2f9ec243f5afe253689215ba8df739` z PR #4, dla którego zaliczono obie kontrole GitHub Actions. Zakres obejmuje katalog, wyszukiwanie, aktualizację Etapu 05 i próbę paczki pod `/ogloszenia/`. Interfejs portalu korzysta z zaakceptowanej koncepcji D. [Etap 05](AUDYT_ETAPU_05.md) · [Galeria](../artifacts/catalog/README.md)

## Dane referencyjne

| Pozycja | Liczba |
|---|---:|
| Kategorie główne | 24 |
| Podkategorie na wszystkich poziomach | 434 |
| Współdzielone definicje atrybutów Etapu 06 | 206 |
| Przypisania współdzielonych definicji do kategorii | 224 |
| Słowniki wielokrotnego użytku | 23 |
| Rekordy hierarchii lokalizacji | 252 |
| Miejscowości podwarszawskie | 129 |
| Dzielnice Warszawy | 18 |
| Rekordy z potwierdzonymi punktami referencyjnymi | 147 |

Słowniki i taksonomia są selekcją redakcyjną. Zachowano także 28 identyfikatorów wcześniejszych definicji, reguły Etapu 05 oraz wartości zapisane w istniejących ofertach. Dane lokalizacji pochodzą z migawki rejestrów GUS TERC i SIMC z 2018 r. oraz GeoNames w paczce geonamescache 3.0.2. Punkty GeoNames zachowują identyfikatory źródłowe i atrybucję CC BY 4.0. Janki i Michałowice pozostają dostępne do wyboru jako miejscowości z potwierdzoną nazwą i rozpoznaną hierarchią. Ich współrzędne pozostawiono puste i wyłączono te rekordy z wyników promienia i mapy. [Taksonomia](CATEGORIES.md) · [Słowniki](DICTIONARIES.md) · [Źródła i licencje](LOCATION_DATA_SOURCES.md)

## Funkcje i stan danych

| Obszar | Wynik |
|---|---|
| Katalog i publikacja | Nawigacja hierarchiczna, megamenu ładowane na żądanie, popularne i ostatnio przeglądane kategorie, strony kategorii i lokalizacji, przekierowania po zmianie adresu. Panel obsługuje porządek klawiaturą i przez przeciąganie, archiwizację, przenoszenie, powiązania, obrazy, SEO i polityki publikacji. [Administracja](CATEGORY_ADMINISTRATION.md) |
| Atrybuty i słowniki | Dziedziczenie, wersje, archiwizacja, zakresy, jednostki, wybory wielokrotne i parametry zależne. Zmiany definicji zachowują dane historyczne. Panel obsługuje import słowników i lokalizacji z walidacją przed zapisem. [Atrybuty](CATEGORY_ATTRIBUTES.md) · [Lokalizacje](LOCATIONS.md) |
| Wyniki i podpowiedzi | MySQL FULLTEXT, dopasowanie tytułu, zapis polskich wariantów i skrótów, podpowiedzi z lokalnej bazy, filtry powiązane z kategorią, usuwalne znaczniki, sortowanie, fasety, siatka i lista. Filtry motoryzacji obejmują zależne marka–model–generacja. [Silnik](SEARCH_ENGINE.md) · [Filtry](SEARCH_FILTERS.md) · [Synonimy](SEARCH_SYNONYMS.md) |
| Zasięg i mapa | Prostokąt ograniczający, odległość w linii prostej z MySQL, opcjonalna geolokalizacja po decyzji użytkownika, punkty referencyjne miejscowości, grupowanie, podgląd i przejście do oferty. Lista i punkty pozostają dostępne przy awarii kafelków. [Geografia](GEOGRAPHIC_SEARCH.md) · [Mapa](MAP_INTEGRATION.md) |
| Wyszukiwania i raporty | Zapis, edycja i ponowne użycie kryteriów, historia z kontrolą retencji i wyłącznikiem, alerty dzienne lub tygodniowe przez bazodanową kolejkę SMTP, raporty agregowane z okresem i rozpoznaniem ruchu testowego. [Alerty](SAVED_SEARCHES.md) · [Analityka](SEARCH_ANALYTICS.md) |
| SEO i kontekst reklam | Canonical, `noindex` wyników wyszukiwania i pustych stron, sitemap katalogu, przekierowania 301 i BreadcrumbList. Reklamy mają kontekst kategorii, lokalizacji, widoku oraz urządzenia. Integracja kampanii pozostaje po stronie osobnego etapu. [SEO](SEARCH_SEO.md) |

Migracja nr 6 dodaje 14 tabel. Katalog otrzymuje ustawienia, przekierowania, powiązania i wersjonowane słowniki. Wyszukiwarka otrzymuje indeksowaną projekcję dokumentów i wartości, zapisane kryteria oraz dzienne agregaty. Indeks w ogłoszeniach wskazuje wersję projekcji i ogranicza koszt uzupełniania danych. Istniejące kategorie, lokalizacje, konta, uprawnienia, sesje i oferty zachowują klucze i wartości. Import czystej instalacji oraz aktualizacja 04 → 05 → 06 korzystają z odrębnych baz. [Schemat](DATABASE.md#erd-etapu-06) · [Aktualizacja](UPGRADE_STAGE_05_TO_06.md)

## Weryfikacja

| Kontrola | Dowód |
|---|---|
| PHP i Laravel | 53 testy PHPUnit, 545 asercji. Zestaw obejmuje regresję wcześniejszych etapów oraz drzewo, koordynaty, filtry, mapę, przekierowania, uprawnienia i alerty. |
| Prototypy A–D | 116 testów Playwright. Prototypy i ich historyczne zrzuty pozostają dostępne. |
| Aplikacja w paczce | 26 scenariuszy wcześniejszych etapów oraz 4 scenariusze katalogu. Zestawy sprawdzają trasę pod `/ogloszenia/`, pełnotekstową projekcję, konta i SMTP, zdjęcia, moderację, filtry mieszkania i samochodu, zasięg, awarię kafelków oraz panel. |
| Migracje | Wersje MySQL 8.0.46 i 8.4.13. W próbie zachowano starsze identyfikatory i próbne wartości, w tym politykę publikacji i parametry oferty. Czysty import wypełnia słowniki i katalog bez kont i ofert prezentacyjnych. |
| Analiza statyczna i zależności | PHP lint, Pint, Larastan, Composer validate i audit, npm audit. Powtarzalność SQL sprawdza `scripts/catalog-reference.py --check`. |
| Zrzuty i dostępność | 19 plików PNG z Chromium. Sprawdzono szerokości 320, 390, 768, 1440 i 1920 px, brak poziomego przewijania i reguły axe dla rejestrowanych widoków. Przegląd objął hierarchię menu, kontrast, filtry, mapę, stan pusty i panel. |

W próbach naprawiono zbyt małe cele kliknięcia w nawigacji, ukryty zapis wyszukiwania na desktopie, początkowe przybliżenie mapy dla promienia, przywracanie przewinięcia po filtrach mobilnych oraz kodowanie znaków w danych próbnych MySQL. Próba równoległej publikacji przywraca regułę kategorii jako wartość JSON bezpośrednio w MySQL, dzięki czemu kolejne scenariusze korzystają z właściwej polityki. [Testy](TESTING.md) · [Zrzuty](../artifacts/catalog/README.md)

## Wydajność

Po pierwszym pomiarze usunięto materializację połączonych wyników FULLTEXT dla ofert z gotową projekcją. Dodano indeksy pokrywające odczyty kategorii i lokalizacji. Fasety korzystają z ograniczonej próbki i jednego grupowania według pól. MySQL w pierwszej próbie spędzał znaczną część czasu na skanowaniu starego indeksu tekstu i odczytach indeksów pojedynczych ofert. Końcowy pomiar planów odnotowuje bezpośredni odczyt nowego FULLTEXT oraz odczyty indeksowane dla dopasowań parametrów. [Plany i surowy wynik](../artifacts/catalog/benchmark.json)

| Scenariusz | 10 tys. mediana / p95 | 100 tys. mediana / p95 | 500 tys. mediana / p95 |
|---|---:|---:|---:|
| Fraza popularna | 110 / 188 ms | 809 / 998 ms | 4 767 / 5 960 ms |
| Fraza i cena | 56 / 87 ms | 319 / 377 ms | 1 850 / 2 249 ms |
| Kategoria i fasety | 58 / 77 ms | 122 / 137 ms | 450 / 904 ms |
| Marka, model i rocznik | 42 / 84 ms | 203 / 270 ms | 752 / 1 624 ms |
| Sortowanie według ceny | 52 / 63 ms | 289 / 440 ms | 3 065 / 4 086 ms |
| Promień i sortowanie odległości | 55 / 79 ms | 286 / 374 ms | 1 835 / 2 166 ms |
| Mapa | 10 / 17 ms | 45 / 104 ms | 171 / 222 ms |
| Autocomplete | 4 / 5 ms | 4 / 5 ms | 3 / 4 ms |
| Fraza rzadka | 20 / 29 ms | 45 / 55 ms | 231 / 469 ms |
| Zero wyników | 11 / 13 ms | 13 / 16 ms | 13 / 15 ms |

Użyto PHP 8.4.28 i MySQL 8.4.13 w kontenerach. Katalog danych tego pomiaru mieścił się na osobnym tmpfs. Uruchomiono po 20 żądań każdego scenariusza przez jądro Laravel oraz cztery procesy równoległe dla frazy z ceną. Przy 100 tys. ofert ten scenariusz użył w medianie 7 zapytań i 300 ms SQL, około 20 ms CPU PHP i 32 MiB szczytu pamięci. Nieskompresowana odpowiedź miała około 45 KB. Cztery równoległe żądania zajęły 128, 652 i 2 984 ms dla trzech rozmiarów danych. JSON zawiera osobne mediany SQL, CPU, liczby zapytań, pamięci i bajtów. Odpowiedź mapy w tym pomiarze poprzedza rozszerzenie okna znacznika o cenę oraz odnośnik do lokalizacji. [Metoda](SEARCH_BENCHMARK.md) · [JSON](../artifacts/catalog/benchmark.json)

Etap 05 mierzył wyszukiwanie frazy z ceną w medianie 24 ms przy 10 tys. i 112 ms przy 100 tys. ofert. W pomiarze Etapu 06 uzyskano 56 i 319 ms. Zmieniły się rozkład danych, projekcja treści, licznik dopasowań i warunki uruchomienia. Wynik przy 500 tys. ofert wskazuje, że szeroka popularna fraza i sortowanie cenowe wymagają próby pod obciążeniem na pakiecie AZ.pl. Licznik kończy odczyt po 5 001 dopasowaniach, a fasety korzystają z próby do 2 500 i jawnie oznaczają przybliżenie. [Pomiar Etapu 05](../artifacts/listings/benchmark.json)

## Pakiet, konfiguracja zewnętrzna i odbiór

GitHub Actions przygotowuje `warszawa-uslugi-etap-06-test.zip`, sumę SHA-256, osobny `upgrade-05-to-06.sql` i dowody prób. Paczka zawiera prywatny kod i vendor, publiczne assety, `install.sql`, migrację, dane referencyjne, konfigurację map, diagnostykę i instrukcje instalacji bez SSH. Podczas próby Apache korzysta z podkatalogu i oddzielnego katalogu prywatnego. Instalacja nie wymaga dodatkowego procesu ani usługi wyszukiwania. [GitHub Actions](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions) · [Instalacja](INSTALLATION_AZ_PL.md) · [FTP i phpMyAdmin](DEPLOYMENT.md)

- Dane osiedli są wąskim zbiorem obejmującym potwierdzone Kabaty. Geometria granic wymaga zweryfikowanego, licencjonowanego źródła. Bezpośredni dostęp do aktualnych eksportów GUS i Geoportalu zwrócił `CONNECT 403`. [Dane lokalne](LOCATION_DATA_SOURCES.md)
- Geokodowanie zewnętrzne ma udokumentowany kontrakt. Bieżące uzupełnianie punktów używa ręcznej edycji i importu. Konfiguracja kafelków jest opcjonalna. Polityki OSM i Nominatim sprawdzono w oficjalnym repozytorium OWG. Test przeglądarkowy sprawdza poprawną odpowiedź serwera kafelków i symuluje jego awarię. [Mapa](MAP_INTEGRATION.md)
- Diagnostyka potwierdza przygotowany profil Apache, PHP i MySQL. Właściwe uprawnienia FTP, limity importu, prywatny harmonogram CRON, poczta i budżet zapytań zależą od konkretnego pakietu AZ.pl. Oficjalna pomoc AZ.pl była niedostępna z sieci środowiska. Weryfikacja konta docelowego pozostaje otwarta. [Profil AZ.pl](HOSTING_AZ_PL.md)

Etap 06 jest zgłoszony do odbioru w formie szkicu PR z wynikami i paczką testową. Stan produkcji zależy od próby na docelowym pakiecie i weryfikacji konfiguracji dostawców. [Galeria](../artifacts/catalog/README.md)
