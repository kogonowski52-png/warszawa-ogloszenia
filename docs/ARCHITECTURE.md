# Architektura aplikacji

## Administracja i profil lokalny

`InstallationProfile` wiąże oznaczenia, adresy i lokalizacje referencyjne z niezależnym środowiskiem. `AdminNavigation` rejestruje trasy z bramkami, `DashboardRead` korzysta z agregatów i indeksów, a centrum operacyjne kieruje do oryginalnych obiegów. Historia wyglądu i biblioteka mediów należą do konkretnej instalacji. Model rejestru jest przygotowany na rejestrację menu przyszłych modułów. [Architektura wdrożeń](MULTI_INSTALLATION_ARCHITECTURE.md)

## Stos i warunek startu

| Warstwa | Wybór do implementacji |
|---|---|
| Serwer | Laravel 13.x, najnowsza poprawka PHP 8.4 jako cel, PDO MySQL i InnoDB. Laravel 13 wspiera PHP 8.3–8.5. Zgodność całego wydania i środowiska HTTP/CRON trzeba udokumentować dla pakietu AZ.pl. |
| Dane | MySQL 8.0+, preferowane 8.4 LTS, wersja z egzekwowanymi `CHECK`, `utf8mb4`, `DATETIME(6)` UTC, natywne prepared statements. |
| Interfejs | Blade SSR, Tailwind CSS 4.x, Alpine.js 3.x w wariancie zgodnym z CSP. Vite 8.x i laravel-vite-plugin 3.x w CI z Node.js 24 LTS. |
| Zależności i testy | Composer 2.x i lockfile, PHPUnit 13.x w CI na PHP 8.4 z aktualnym patchem, Playwright i GitHub Actions. Macierz PHP odpowiada faktycznie wspieranym pakietom; aktualizacje w kontrolowanych PR. |
| Produkcja | GitHub Actions tworzy ZIP z `vendor/` i `build/` oraz SQL. PHP wykonuje żądania, a AZ.pl uruchamia krótkie zadania CRON. Poczta idzie przez SMTP. |

Środowisko, wersje i daty wsparcia sprawdzać przed każdym większym wydaniem. Jeśli bramka Laravel 13 lub AZ.pl nie przejdzie, zatrzymać wybór runtime i uzgodnić kompatybilny pakiet hostingu z właścicielem. [Laravel 13](https://github.com/laravel/docs/blob/13.x/releases.md) · [Wymagania Laravel](https://github.com/laravel/docs/blob/13.x/deployment.md) · [Vite](https://github.com/vitejs/vite/blob/main/docs/guide/index.md) · [Wymagania PHPUnit](https://github.com/sebastianbergmann/phpunit/blob/13.0.0/composer.json)

## Granice modułów

Monolit modularny. Każdy moduł ma własne przypadki użycia, polityki, walidatory i repozytoria tam, gdzie zapytanie wymaga współdzielenia. Blade i kontrolery zależą od przypadków użycia. Moduły czytające cudze dane korzystają z jawnych zapytań/projekcji. Zmiany stanu przechodzą przez właściciela modułu.

| Moduł | Dane i odpowiedzialność | Punkty styku |
|---|---|---|
| Identity | Użytkownicy, logowanie, weryfikacja, 2FA, uprawnienia, blokady i zgody | Role dla firm, reklamodawców i operacji administracyjnych |
| Taxonomy & Geography | Drzewo, wersje schematów, reguły kategorii, lokalizacje | Oferty, wyszukiwanie, ceny, SEO, targetowanie |
| Listings & Media | Rewizje, publikacja, dostępność, promocje przypisane do ofert, zdjęcia, import/eksport | Moderacja, geografia, Commerce, Search, firmy |
| Search & Discovery | Pola wyszukiwawcze, ranking, filtry, mapa, porównanie, obserwowane i zapisane konfiguracje | Indeksy MySQL, treść publiczna, zgody na alerty |
| Conversations | Wątki, uczestnicy, wiadomości, liczniki, powiadomienia i skrzynka | Tożsamość, blokady, listing/firmy/zlecenia, SMTP |
| Business & Reviews | Firmy, członkowie, godziny, obszar, portfolio, leady, reputacja | Weryfikacja, oferty, zlecenia, Premium i analityka |
| Requests | Zlecenia, oferty wykonawców, wybór i zamknięcie | Firmy, rozmowy i moderacja |
| Trust & Safety | Zgłoszenia, kolejka moderacji, dowody, decyzje, odwołania, audyt | Listingi, firmy, wiadomości po legalnej eskalacji, reklamy i opinie |
| Commerce | Produkty, cenniki, koszyki/zamówienia, limity, uprawnienia i abonamenty | Publikacja, reklama, firmy, księga płatności |
| Billing | Adapter PSP, próby, zdarzenia, uzgodnienia, refund, faktury | Commerce i raporty, adapter fakturowy, SMTP |
| Advertising | Kampanie, formaty, rezerwacje, emisja, pomiary, płatności i zgody | Billing, polityka treści, Consent, Analytics |
| Publishing & SEO | CMS, poradniki, redakcja, menu, newsletter, metadane, sitemap, przekierowania | Taksonomia, treść publiczna i zgody |
| Analytics | Zdarzenia, agregaty i raporty przeznaczone dla sprzedającego, firmy, reklamodawcy i administracji | Finansowe źródła z Billing, zgody, liczniki emisji i kontaktów |
| AI | Asynchroniczne sugestie i sygnały, dostawcy, limity, historia decyzji | Moderacja, kreator, kategorie i wyszukiwarka |
| Administration & Operations | Panel własny, diagnoza, nastawy wersjonowane, zarządzanie kopiami, CRON i instalacja | Jawne uprawnienia i przypadki użycia modułów, audyt |

## Przepływy i spójność

- SSR pierwszego widoku zwraca treść i metadane. Alpine obsługuje lokalne otwieranie paneli, ładowanie fragmentów i galerię. Formularze mają walidację po stronie serwera. Żądania JSON korzystają z tej samej autoryzacji i używają przewidywalnych kodów błędów.
- Przypadek użycia zapisuje zmianę, wersję i `outbox_events` w jednej transakcji MySQL. Bounded worker publikuje zdarzenia po zatwierdzeniu transakcji. Konsumenci deduplikują po identyfikatorze i typie zadania. Synchronizacja publicznej widoczności odbywa się w tej samej transakcji co publikacja lub wycofanie. Wyszukiwarka przy odczycie dodatkowo kontroluje stan, datę wygaśnięcia i uprawnienia.
- Odczyty uprawnień, sald, ceny i publikacji po zapisie korzystają z bazy. Widok publiczny i agregaty mogą mieć opóźnienie opisane w [budżetach](TESTING.md). Zmiana widoczności natychmiast wyklucza rekord z odczytu także przy chwilowo nieaktualnym indeksie.
- Zdjęcia trafiają najpierw do prywatnej kwarantanny. Worker waliduje wymiary, dekoduje w ograniczonym budżecie, usuwa metadane i tworzy warianty. Publiczne wyłącznie warianty opublikowanych treści. Dozwolone wideo jako zatwierdzony URL dostawcy z listy albo plik z osobnym limitem i bezpiecznym transkodowaniem poza hostingiem, po zatwierdzeniu dostawcy.
- Import i eksport operują na małych paczkach z `cursor`, walidacją rekordu i raportem błędów. Eksport prywatnie, krótkotrwałym podpisanym linkiem. Ochrona CSV przed interpretacją wartości jako formuł.
- Panel, webhooki, zadania CRON, instalator i media korzystają z oddzielnych grup tras. Sekrety pozostają prywatne, a komunikacja z integracjami ma małe limity czasu i kontrolowane ponowienia.

## Szukaj lokalnie

SSR generuje indeks ofert wyłącznie z opublikowanej projekcji wyszukiwania. Początkowa strategia to MySQL FULLTEXT po tytule i opisie oraz znormalizowane warianty i zarządzane synonimy. Test korpusu polskich fraz ma wykazać jakość odmian, znaków diakrytycznych i krótkich słów. Parametry i ceny ograniczają się do indeksowanych pól. Zapytania wiążą parametry przez PDO. Dla filtrów listujących wiele wartości ustalić górny limit liczby wymiarów i parametrów.

Promień działa przez wstępne ograniczenie zakresem punktów i obliczenie odległości po wybranych kandydatach. Dane pochodzą z kuratorowanej hierarchii miejscowości i centroidów. Publicznie pokazujemy przybliżony obszar, z wyjątkiem celowo publikowanego adresu firmy. Mapa ładuje klastry dopiero po wyborze widoku i nie pobiera nieograniczonej liczby wyników. Dostawca map i geokodowania jest wymienny. Licencję podkładu, atrybucję, retencję i regulamin geokodowania zatwierdzić przed integracją.

Sortowanie ma stały tie-breaker po identyfikatorze, a udział płatnego rankingu osobny limit i etykietę. Głęboka paginacja korzysta z keyset dla stabilnych sortowań, a indeksowalne strony kategoriowe z jawnego budżetu paginacji. Zapisane wyszukiwania przechowują wersjonowaną listę dozwolonych filtrów i obsługują rezygnację z alertów.

## Konto, ruch i harmonogram

- Sesje plikowe na pojedynczym hoście AZ.pl z prywatną ścieżką i czyszczeniem. Cache plikowy dla widoków, kalkulacji i krótkich odczytów, blokady finansowe i zadaniowe w InnoDB. Atomowość i invalidacja cache na zdarzeniach z testem. Brak trwałych połączeń PDO.
- Rozmowy odświeżane przez krótki polling z kursorem i `ETag`. Parametr `poll_interval_seconds` zarządzany w zatwierdzonych widełkach, początkowo 30 s w aktywnym wątku, co najmniej 15 s. Po ukryciu karty przerwa, po błędach backoff z jitterem. Liczniki i wątek pobierane jednym żądaniem, bez ponownego ściągania historii. WebSocket opcjonalny jako osobna decyzja.
- Szybkie żądania odcinają obciążenie i przesuwają wysyłki, miniatury, eksporty, agregaty, odnawianie, faktury, przetwarzanie webhooków i AI do kolejki bazodanowej. Cron korzysta z pojedynczego lease, niewielkich paczek, różnej częstotliwości wg zadania i przywraca pracę po awarii. [Mechanizm AZ.pl](HOSTING_AZ_PL.md)
- AI ma porty dla generowania tekstu, klasyfikacji, scoringu i wyszukiwania. Wnioski oznaczamy jako sugestie, moderacja zatwierdza decyzję, użytkownik może edytować opis. Kontroler kosztów egzekwuje limit na konto i globalny limit dzienny przed wysłaniem. Dane są minimalizowane, sekrety prywatne, odpowiedź walidowana schematem. Awaria, czas odpowiedzi lub brak zgody pozostawiają klasyczną ścieżkę. Wyszukiwanie semantyczne korzysta z adaptera opcjonalnego dostawcy po decyzji o ochronie danych i koszcie, z wynikami sprawdzanymi w MySQL.
- PWA ma scope `/ogloszenia/`, wersjonowane assety i offline tylko dla publicznej powłoki. Wyklucza widoki prywatne, koszyki, webhooki i sesje oraz usuwa obce wersje cache portalu przy aktywacji.

## Kontrakty adresów

| Powierzchnia | Wzorzec względny względem `/ogloszenia/` |
|---|---|
| Główna i wyniki | `/`, `/szukaj?q=…`, `/k/{slug}`, `/w/{lokalizacja}`, `/k/{slug}/w/{lokalizacja}` |
| Oferta i firma | `/o/{public_id}/{slug}`, `/firma/{public_id}/{slug}`, `/zlecenia` |
| Konto i operacje | `/konto`, `/panel-firmy`, `/reklamodawca`, `/admin` |
| Integracje | `/integracje/platnosci/{operator}/webhook`, `/platnosci/powrot/{public_id}`, `/sitemap.xml` |

Konfiguracja serwerowa ufa tylko właściwej domenie i zaufanym proxy. Generowanie tras, zasobów, linków podpisanych i webhooków ma testy na HTTPS w podkatalogu. [WDROŻENIE](DEPLOYMENT.md) · [SEO](SEO_STRATEGY.md)

## Kod i granice Etapu 03

Laravel jest odrębnym projektem w `portal/`. Kod modułów jest w `app/Modules`, trasy w `routes/web.php`, a komponenty w `resources/views/components`. Prototypy A–D mają własne ścieżki i testy. CLI i HTTP korzystają z jednego bootstrapu Laravel. W kopii instalacyjnej HTTP ustawia katalog publiczny na `<docroot>/ogloszenia`. Front controller ładuje prywatny kod przez ścieżkę rodzeństwa docroot, a Vite używa relatywnych URL dla zasobów wewnątrz CSS.

| Moduły | Zakres i zależność |
|---|---|
| Core, Categories, Locations, Listings, Search | Core składa publiczny katalog. Listings stosuje wspólny warunek publikacji i ograniczone odczyty relacji. Categories i Locations dostarczają słowniki, a Search waliduje, stosuje indeks pełnotekstowy i paginuje wyniki. |
| Identity, Users, Security | Model konta, role i uprawnienia, Gate, polityka właściciela, ciasteczka i nagłówki. W Etapie 04 dochodzą pełne przepływy uwierzytelniania i profili. |
| System, Administration | System zapisuje kontrolę kolejki w dzienniku i obsługuje dzierżawę. Administration pokazuje aktualny odczyt w osobnym layoucie. Dostęp wymaga uwierzytelnienia i uprawnienia. |
| Companies, Reviews, Jobs, ServiceRequests | Etapy 08–09. Korzystają z Identity, katalogu i lokalizacji. |
| Messaging, Notifications, Favorites | Etapy 05–07. Korzystają z konta i publicznych identyfikatorów ofert. |
| Payments, Billing, Subscriptions, Promotions | Etapy 10–11. Operacje idą przez zamówienie, niezmienne referencje i księgę. |
| Advertising, Analytics, Moderation | Etapy 12–14 i 18. Emisja i moderacja korzystają ze stanów treści, uprawnień, ról, rozliczeń i zgód. |
| CMS, SEO, AI, Integrations | Etapy 15–17 i kolejne. Integracje używają adapterów i prywatnej konfiguracji. |

Rejestr tras Etapu 03 obejmuje `/`, `/kategorie`, `/szukaj`, `/oferta/{publicId}`, `/sitemap.xml`, `/konto` i chronione `/admin` z podwidokami. Prefiks zależy od położenia instalacji i `APP_URL`. Trasy firm, zleceń, dodawania, wiadomości, ulubionych, cennika, reklam i poradników pozostają w planie i stanie prototypu do etapów odpowiednich modułów. [Etapy](ROADMAP.md) · [Instalacja testowa](INSTALLATION_AZ_PL.md)

Wersjonowane pliki `config/` definiują nazwę i logo, PLN, locale `pl`, wyświetlanie czasu w `Europe/Warsaw`, limity mediów, plikowy tryb konserwacji, SEO, sesje, cache i kolejkę. Lokalny `.env` w katalogu prywatnym uzupełnia adres i kontakt, SMTP, dane MySQL, klucz aplikacji, flagi rejestracji, reklam i indeksowania oraz identyfikatory integracji. Panel systemowy pokazuje wybrane wartości bez sekretów. Etap 03 dostarcza konfigurację, a kolejne moduły wykorzystają ją w swoich przepływach. [Instalacja](INSTALLATION_AZ_PL.md)

## Etap 04 · Identity, Users, Administration

Identity obsługuje rejestrację, hasła, tokeny e-mail, Google OAuth i weryfikację TOTP. Kontroler utrzymuje przejścia stanów w szyfrowanej sesji i stosuje wspólne operacje pobrania dostępu. Warstwa SQL zapisuje jednorazowe tokeny i kody, wersje sesji, zgody i ślad bezpieczeństwa. Ścieżki używają tras nazwanych i jednego prefiksu `/ogloszenia/`. [Uwierzytelnianie](AUTHENTICATION.md)

Users oddziela dane prywatnego człowieka od danych firmy i jawnie projektuje pola publiczne. Administration korzysta z uprawnień niezależnych od nazw ról, odrębnego layoutu SaaS i transakcyjnych operacji. Po przekroczeniu zakresu uprawnień serwer odpowiada odmową. Firmy, treści, transakcje i komunikacja mogą w kolejnych etapach wykorzystać tożsamość bez kopiowania sesji i zgód. [Role](ROLES_PERMISSIONS.md) · [Prywatność](USER_DATA_PRIVACY.md)

Portal przechowuje sesje w odrębnej tabeli MySQL i nadal używa cache plikowego. Poczta korzysta z kolejki MySQL. Prywatne zdjęcia i logo są oddzielone od dokumentu głównego domeny i serwowane po kontroli dostępu. Apache/PHP i prywatny CRON obsługują wykonanie na hostingu. [Instalacja](INSTALLATION_AZ_PL.md)

## Etap 05 · Listings

`ListingDrafts` zapisuje stan kreatora i numer edycji w MySQL. `ListingInput` normalizuje dane, a `CategoryRules` scala reguły i definicje atrybutów z przodków kategorii. `ListingLifecycle` rejestruje zdarzenia i rewizje, pobiera aktualną politykę i przełącza dane publiczne w transakcji. Blokada właściciela serializuje operacje zużywające limit lub uprawnienie. [Ogłoszenia](LISTINGS.md) · [Polityka](LISTING_PRICING_POLICY.md)

`ListingMedia` koduje trzy wielkości WebP do prywatnego katalogu, a osobne trasy autoryzują właściciela, moderatora oraz odczyt publiczny. Blade renderuje katalog, szczegóły, panel właściciela i panel moderacji. Atrybuty i relacje kart są pobierane partiami, a katalog i szczegóły mają wspólny warunek widoczności. Komponenty reklamowe rezerwują identyfikatory miejsc z układu D, a przy braku emisji pozostają ukryte. [Media](LISTING_MEDIA.md) · [Moderacja](LISTING_MODERATION.md)

Ulubione gościa są związane z sesją i scalane przy logowaniu. Statystyki oferty korzystają z krótkich kluczy w cache plikowym i dziennych agregatów MySQL. CRON obsługuje daty publikacji, powiadomienia, aktualizację popularności i porządkowanie, pod wspólną dzierżawą MySQL. Bieżące działanie wykorzystuje Blade i dedykowane trasy HTTP pod `/ogloszenia/`. [Cykl](LISTING_LIFECYCLE.md) · [Statystyki](LISTING_ANALYTICS.md)

## Etap 06 · Katalog i wyszukiwanie

Moduł Catalog korzysta z istniejących tabel `categories` i `locations`. Rozszerza je o wskazania do wiarygodnych źródeł, przekierowania, atrybuty, słowniki i ustawienia nawigacji. Rdzeń reguł Etapu 05 składa istniejące definicje z przypisaniami katalogu. Zmiany polityk płatności nadal przechodzą osobną ścieżkę uprawnień. [Kategorie](CATEGORIES.md) · [Lokalizacje](LOCATIONS.md)

Search używa projekcji FULLTEXT i typowanych parametrów. Publiczny warunek pozostaje w rekordzie oferty, więc indeks pomocniczy nie nadaje widoczności. Ten sam obiekt kryteriów zasila listę, mapę i alerty. Przeglądarka porusza mapą Leaflet i pobiera tylko prostokąt. Odświeżanie indeksu, retencja raportów i alerty pracują w krótkim prywatnym CRON razem z kolejką. [Silnik](SEARCH_ENGINE.md) · [Mapa](MAP_INTEGRATION.md) · [Zapisy](SAVED_SEARCHES.md)

## Etap 07 · Komunikacja i powiadomienia

`Messaging` obsługuje rozmowy z kontekstem oferty, członkostwo i prywatne pliki. Kontroler używa tras Blade, JSON zmiennej historii i potwierdzeń. Transport HTTPS jest wymienny na przyszłym etapie, ponieważ główny stan wynika z pozycji wiadomości w bazie i aktualizacji kursora. Wątek ma stabilny publiczny identyfikator oraz oddzielne klucze oferty, właściciela, inicjatora i firmy. Dalszy kontekst zlecenia, oferty wykonawcy, obsługi klienta lub kampanii będzie korzystał z jawnej relacji domenowej i własnej polityki członkostwa.

```mermaid
flowchart LR
  A[Blade i przeglądarka] -->|HTTPS /ogloszenia/| B[Kontrolery i uwierzytelnianie]
  B --> C[Messaging]
  C --> D[(MySQL)]
  C --> E[Prywatne warianty WebP]
  B --> F[Notifications]
  C --> F
  F --> D
  G[Krótki CRON CLI] --> F
  G --> D
  G --> H[SMTP]
```

`Notifications` ma wspólny kontrakt typu, klucza źródła i decyzji preferencji. Dane z ogłoszeń, zapisanych wyszukiwań, bezpieczeństwa i administracji zapisują zdarzenia idempotentne. Skrzynka użytkownika korzysta z chronionych odczytów, a CRON z harmonogramu i kolejki bazodanowej. Produkcja zachowuje file cache, PHP, MySQL i SMTP. [Komunikator](MESSAGING.md) · [Kolejka](NOTIFICATION_QUEUE.md) · [ERD](DATABASE.md#erd-etapu-07)

## Etap 08 · Katalog firm

CompanyProfiles rozszerza dane rejestrowe konta o stabilną wizytówkę i wersjonowane dane publiczne. CompanyCatalog buduje filtrowanie z drzewa Catalog, FULLTEXT i rzutów lokalizacji, godzin, usług oraz ocen. Publiczne widoki używają Blade i krótkiego cache plikowego. Wszystkie mutacje zarządzania przechodzą przez uprawnienia CompanyAccess i transakcyjne blokady firmy.

```mermaid
flowchart LR
  A[Istniejące konto przedsiębiorcy] --> B[Szkic i treść wizytówki]
  B --> C[Moderacja i audyt]
  C --> D[Wersja publiczna]
  D --> E[Katalog, mapa i usługi]
  E --> F[Zapytanie klienta]
  F --> G[Komunikator i skrzynka firmy]
  E --> H[Opinie i metryki]
  H --> I[(MySQL)]
  G --> I
  J[Prywatny CRON] --> I
  J --> K[SMTP]
```

Pakiety definiują możliwości czasowe, a sprawy weryfikacyjne, własność i dowody opinii mają odrębne cykle życia. Klucze publiczne usług, zdjęć i wątków są sprawdzane razem z relacją do firmy. Aktualizacja z Etapu 07 zachowuje wątki ofertowe i ich załączniki. [Katalog firm](COMPANY_DIRECTORY.md) · [ERD Etapu 08](DATABASE.md#erd-etapu-08)

## Giełda zleceń

`ServiceRequests` współdzieli konta, hierarchię, mapy, RBAC firm, wizytówki, opinie, komunikator i powiadomienia. Zapis szkicu, zatwierdzona projekcja i rewizja oferty mają inne modele odczytu. Kontekst oferty w istniejącej rozmowie wskazuje konkretną firmę i zlecenie, a wybór zachowuje dokładny numer rewizji i kopię zaakceptowanych warunków.

CRON obsługuje stronicowane dopasowania, wygaśnięcie zleceń, okres potwierdzenia, rezerwacje uprawnień i usuwanie zdjęć. `Notify` i baza zadań obsługują alerty z harmonogramem. Polityki odpowiedzi i kontaktu mają wewnętrzny rejestr przydziałów. [Giełda](SERVICE_REQUESTS.md) · [Dopasowania](CONTRACTOR_MATCHING.md)

## Etap 10 · finanse

Laravel obsługuje sklep, checkout i rejestr sprzedaży w module finansowym. Zakup tworzy pozycje z utrwalonymi cenami i szyfrowane dane stron. Interfejsy operatorów weryfikują wpłatę przed zapisem uprawnień Etapów 05, 08 i 09. Przydział, wystawienie dokumentu, KSeF i powiadomienia używają trwałych zadań i wspólnej dzierżawy CRON. Integracje HTTP wykonują się poza blokadami rekordów zamówienia.

[Zamówienia](ORDERS.md) · [Płatności](PAYMENTS.md) · [Fakturowanie](BILLING.md)

## Etap 11 · monetyzacja

Monetyzacja dostarcza produkty przez ścieżkę Etapu 10. Ceny i zakresy utrwala zapis pozycji. Zakończenie publikacji i dostępów jest sprawdzane przy odczycie. Promocje korzystają z indeksowanej projekcji aktywnych miejsc. Harmonogram obsługuje krótkie przeliczenia agregatów i powiadomienia. [Monetyzacja](MONETIZATION.md)

## Etap 12 · reklamy i agregaty

Moduł Advertising grupuje miejsca według publicznej trasy. Dzieli stan kampanii, kreacji, rezerwacji i rozliczenia. Serwer odczytuje aktualne limity z MySQL i renderuje tylko zakwalifikowane reklamy. Zadania CRON zapisują dzienne projekcje i wznawiają odbudowę generacji. [Architektura i ERD](ADVERTISING_ARCHITECTURE.md)
