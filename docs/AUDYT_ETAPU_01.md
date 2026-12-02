# Audyt wykonania Etapu 01

2 grudnia 2026. Punktem odniesienia był pełny MASTER PROMPT i późniejsze obowiązkowe wymagania hostingu AZ.pl. Zbadano repozytorium i uruchomiono je w Chromium. Ocena gotowości dotyczy przeglądu i wyboru koncepcji. Wybór właściciela otwiera Etap 02, a potwierdzenie infrastruktury AZ.pl jest osobną bramką Etapu 03.

## Macierz MASTER PROMPTU

| Sekcja | Wynik audytu | Pokrycie i dowód |
|---|---|---|
| 1 · Projekt | Pokryte | Polski, PLN, Europe/Warsaw, 18 dzielnic i okolice, izolacja od istniejącej strony, docelowy prefiks, repozytorium i instalacja FTP/FTPS z phpMyAdmin. [Plan](MASTER_PLAN.md) |
| 2 · Jakość | Gotowe do oceny właściciela | Odrębne logotypy SVG, lokalne obrazy i fonty, hierarchia treści, karty oraz akcje w trzech samodzielnych stylach. Ocena jakości obejmowała 36 widoków i sekcje poniżej pierwszego ekranu. [System wizualny](DESIGN_SYSTEM.md) |
| 3 · Technologia | Pokryte w projekcie, zgodność hostingu otwarta | Laravel 13 pod warunkiem zgodności, preferowany PHP 8.4, MySQL 8.0.16+, SSR Blade, Tailwind, Alpine, Vite, Composer, PHPUnit, Playwright i GitHub Actions. Produkcja przewiduje wydanie bez obowiązkowych usług Node, Docker i Redis oraz bez SSH. [Architektura](ARCHITECTURE.md) |
| 4 · Zakres funkcjonalny | Pokryty w projekcie | Portal obejmuje wyszukiwarkę z promieniem, filtrowanie, listę/siatkę/mapę, trzy sposoby odkrywania ofert, zapisy i porównania, profile, firmy, zlecenia, treści i cennik. Zaprojektowano kreator, media, cykl publikacji i moderacji, import/eksport, konto i 2FA, komunikację, zgody, reputację, zarządzanie firmą i leady. [Wymagania](REQUIREMENTS.md) · [Przepływy](USER_FLOWS.md) · [Dane](DATABASE.md) |
| 5 · Kategorie | Pokryte w projekcie | 20 kategorii głównych od usług do pozostałych, z podkategoriami i liśćmi. Schematy i atrybuty wersjonowane, zasady dziedziczenia, filtry, limity i reguły płatności. [Kategorie](CATEGORIES.md) |
| 6 · Monetyzacja | Pokryta w projekcie | Płatna publikacja, limity, podbicie, wyróżnienia i miejsca ekspozycji, pakiety, abonamenty, Premium, rabaty, polecenia, reklama własna, AdSense, artykuły sponsorowane. Administrator zarządza wersjami cen i okresów. [Monetyzacja](MONETIZATION.md) |
| 7 · Płatności | Pokryte w projekcie, doprecyzowano odbiór | Przelewy24, PayU i adapter, BLIK, przelewy i karty przez PSP, statusy, webhooki z podpisami, idempotencja, zwroty, faktury i uzgodnienia. Rozróżniono identyczność zdarzenia od zgodności kwoty i zapisano dowody wymagane od każdego sandboxu. [Płatności](PAYMENTS.md) |
| 8 · Reklama i AdSense | Pokryte w projekcie, doprecyzowano odbiór | Samoobsługa reklamodawcy, zakup, kalendarz, rezerwacja, kreacje i moderacja, targetowanie, rotacja, limit, raporty i rozliczenia, zakończenie, zastępstwa. Sześć formatów wymiarowych i reklamy natywne. Testy zgody i jej cofnięcia, kwalifikacji kontekstu, kompensacji pustego slotu oraz awaryjnego wyłączenia. [Reklama](ADVERTISING.md) |
| 9 · Administracja | Pokryta w projekcie | Macierz obejmuje dashboard, sprzedaż i ruch, konta/firmy, ogłoszenia i taksonomię, moderację, finanse, reklamy i AdSense, SEO, redakcję, newsletter, powiadomienia i szablony, menu i wygląd, integracje i ustawienia, role, logi, kopie i diagnostykę. Źródła statystyk powiązano z danymi i uprawnieniami. [Panel](ADMIN_PANEL.md) |
| 10 · SEO | Pokryte w projekcie | 18 dzielnic, okolice i selektywne strony kategorii oraz lokalizacji, kontrola pustych zbiorów, canonical, robots, XML, breadcrumbs, OG, schema, statusy i przekierowania, GSC, GA ze zgodami, linkowanie, CWV i reguły filtrów. Kwestia istniejącego robots.txt w katalogu domeny pozostaje do weryfikacji przy wdrożeniu. [SEO](SEO_STRATEGY.md) |
| 11 · AI | Pokryte w projekcie | Opisy, tytuły, korekta, kategorie, jakość, spam, duplikaty, moderacja i wyszukiwanie semantyczne. Dostawca wymienny, limity kosztów, odłączenie i ścieżka klasyczna. [Architektura](ARCHITECTURE.md) · [Plan testów](TESTING.md) |
| 12 · Bezpieczeństwo i prawo | Pokryte w projekcie | Kontrole OWASP, sesje i CSRF, XSS, parametryzacja SQL, IDOR, uploady, limity i boty, prywatność, zgody, RODO, kwalifikacja DSA, zgłoszenia i odwołania, audyt i odtwarzanie. Teksty prawne do weryfikacji przed publikacją. [Bezpieczeństwo](SECURITY.md) |
| 13 · Interfejsy | Wykonane | A, B i C × główna, wyniki, szczegóły. Na każdej głównej potwierdzono nagłówek, kategorie, wyszukiwanie, promowane i najnowsze oferty, reklamę, firmy, usługi, zlecenia, dzielnice, poradniki, stopkę i nawigację mobilną. Pochodzenie zasobów opisano wraz z licencjami fontów. [Przegląd](../prototypes/index.html) · [System wizualny](DESIGN_SYSTEM.md) |
| 14 · Prototypy i zrzuty | Wykonane i ponownie zweryfikowane | Trzy osobne katalogi, wspólny przełącznik, serwer bez bazy, 39 PNG z Playwright, brak przepełnienia dokumentu w wymaganej macierzy. Poprawki dla 320 px i 1181 px. [Zrzuty](../artifacts/screenshots/) |
| 15 · Dokumentacja | Kompletna | Sprawdzono README, AGENTS i każdy z 18 nazwanych dokumentów w `docs/`. Osobny profil hostingu spełnia dodatkowy wymóg pliku. Sprawdzono 186 lokalnych odsyłaczy w dokumentacji. [Indeks](../README.md) |
| 16 · Harmonogram | Komplet 01–23 | Kolejność, zakres, zależności, testy i kryteria odbioru dla wszystkich etapów. [Mapa etapów](ROADMAP.md) · [Warunki odbioru](ACCEPTANCE_CRITERIA.md) |
| 17 · Zasady pracy | Zastosowane | Zakres Etapu 01 i jawne ograniczenia. Próby lokalne używają wyłącznie danych demonstracyjnych. Akceptacja projektu i wydanie produkcyjne pozostają decyzjami właściciela. |
| 18 · Dostarczenie | Lokalnie gotowe do przeglądu | Sprawdzony pusty punkt startowy, dokumentacja, architektura i model, prototypy, testy i zrzuty, podgląd i workflow. Repozytorium zdalne zwróciło pustą listę referencji. Zdalny PR i wykonanie workflow na GitHubie oczekują na publikację gałęzi. [Historia Etapu 01](PROJECT_STATUS.md) |

## Zgodność projektu z AZ.pl

Wszystkie pozycje mają pokrycie projektowe. Poniższe dowody są wymagane na wybranym pakiecie AZ.pl. Audytowana instancja to Codex Cloud. Ponowna próba odczytu oficjalnej pomocy AZ.pl zwróciła `CONNECT 403` z proxy, więc zgodność usług operatora wymaga dalszej weryfikacji. [Profil AZ.pl](HOSTING_AZ_PL.md)

| Wymagania | Zaprojektowany mechanizm i dowód do odbioru |
|---|---|
| PHP 8.4, Laravel 13 warunkowo, MySQL 8.0+ | Wersje HTTP i CRON, rozszerzenia i limity, `composer check-platform-reqs` w zgodnym CI, wersja MySQL, prawa SQL i silnik InnoDB. |
| FTP/FTPS i phpMyAdmin, bez SSH | Transfer rozpakowanej paczki, import wersjonowanego SQL, instalacja oraz kontrolowana aktualizacja i odtworzenie po przerwanym imporcie. |
| Brak wymagania Dockera, Redisa, Node.js i Composera na produkcji | CI buduje assety, vendor, ZIP i SQL. Plikowy cache, MySQL i krótkie procesy PHP na produkcji. |
| Bezpieczny instalator, pierwszy administrator i diagnostyka | Dostęp jednorazowy i przez TLS, atomowe znaczniki, blokada ponownej instalacji, test rozszerzeń, DB, zapisu, obrazu, SMTP i CRON na koncie. |
| Oddzielenie plików i istniejącej strony, `.htaccess`, podkatalog | Publiczne artefakty w `/ogloszenia/`, prywatne poza docroot, sprawdzian rewrite, assets i test izolacji odpowiedzi aplikacji głównej. |
| Mechanizm `cron-5min.php`, blokada publiczna i krótka kolejka | Udokumentowany trigger i interpreter, kontrola dostępu, odrzucone żądania publiczne, trzy przebiegi i próba nakładania. Transakcyjne dzierżawy i ponawianie zadań. |
| Wiadomości prywatne bez WebSocket, regulowany interwał | Polling z kursorem, ETag i backoff. Pomiar opóźnień i wpływu na liczbę połączeń MySQL. |
| Zasoby, zdjęcia, SMTP i dane | Krótkie zapytania i ograniczone połączenia, budżety CPU/RAM, kompresja i miniatury w kolejce, plikowy cache, test SMTP z TLS, zachowanie danych przy aktualizacji. |

Weryfikacja `/ogloszenia/` objęła prototypy HTTP, przejście między wszystkimi widokami, przekierowanie z zachowaniem query, typy MIME i nagłówki zasobów, odpowiedzi poza prefiksem oraz brak ucieczki zasobów z prefiksu. Projekt produkcyjny dodatkowo obejmuje Laravel, cookies, sesje, canonical, sitemap, webhooki i PWA. Ich wykonanie i próba na AZ.pl są dalszymi bramkami, opisanymi wraz z procedurą zachowania istniejącej strony. [Wdrożenie](DEPLOYMENT.md)

## Jakość wizualna i funkcjonalności dostępne teraz

- **A · Modern Marketplace** ma jasny układ, zielone akcje, moduł kategorii z ikonami, siatkę wyników i galerię jako pierwszą część oferty. Na dużym ekranie wyszukiwanie i fotografia dzielą przestrzeń, na małym zdjęcie schodzi niżej. [Pełna główna](../artifacts/screenshots/concept-a-home-full.png)
- **B · Metropolitan Warsaw** wykorzystuje granat, szeryfy, nocną panoramę i oszczędną czerwień. Lista ma domyślnie układ wierszowy, a szczegóły eksponują nazwę nad galerią. Przy 390 px widać galerię i akcję kontaktu. [Pełna główna](../artifacts/screenshots/concept-b-home-full.png)
- **C · Commercial Premium** łączy trzy kolumny z bocznym menu i osobną reklamą. Tablet przesuwa reklamę pod obszar wyszukiwania. Na telefonie blok kontaktu poprzedza galerię, a boczne kategorie zmieniają się w sekcję. [Pełna główna](../artifacts/screenshots/concept-c-home-full.png)

Oceniono odstępy, kadrowanie, gęstość, etykiety, czytelność akcji, kolejność i zachowanie wąskich ekranów. Zestawienia ilustrują różnice kierunków. W Etapie 02 warto porównać w wybranym kierunku widoczność ofert i reklamy w pierwszym ekranie oraz sposób ujednolicenia komponentów. Właściciel zatwierdza kierunek.

Dostępne ścieżki obejmują nawigację i przełącznik koncepcji, frazę bez znaków diakrytycznych, wybór dzielnicy lub miejscowości, filtry ceny i kategorii, sortowanie, przełączenie siatka/lista, pusty wynik, przejście do oferty, galerię, obserwowanie i usunięcie obserwowania, demonstracyjny kontakt, szkic i podgląd oraz otwarcie poradnika. Dane i akcje demonstracyjne mają jawne oznaczenia.

| Widok | 1440 × 1000 | 1920 × 1080 | 768 × 1024 | 390 × 844 |
|---|---|---|---|---|
| Główna A/B/C | [A](../artifacts/screenshots/concept-a-home-1440x1000.png) · [B](../artifacts/screenshots/concept-b-home-1440x1000.png) · [C](../artifacts/screenshots/concept-c-home-1440x1000.png) | [A](../artifacts/screenshots/concept-a-home-1920x1080.png) · [B](../artifacts/screenshots/concept-b-home-1920x1080.png) · [C](../artifacts/screenshots/concept-c-home-1920x1080.png) | [A](../artifacts/screenshots/concept-a-home-768x1024.png) · [B](../artifacts/screenshots/concept-b-home-768x1024.png) · [C](../artifacts/screenshots/concept-c-home-768x1024.png) | [A](../artifacts/screenshots/concept-a-home-390x844.png) · [B](../artifacts/screenshots/concept-b-home-390x844.png) · [C](../artifacts/screenshots/concept-c-home-390x844.png) |
| Lista A/B/C | [A](../artifacts/screenshots/concept-a-list-1440x1000.png) · [B](../artifacts/screenshots/concept-b-list-1440x1000.png) · [C](../artifacts/screenshots/concept-c-list-1440x1000.png) | [A](../artifacts/screenshots/concept-a-list-1920x1080.png) · [B](../artifacts/screenshots/concept-b-list-1920x1080.png) · [C](../artifacts/screenshots/concept-c-list-1920x1080.png) | [A](../artifacts/screenshots/concept-a-list-768x1024.png) · [B](../artifacts/screenshots/concept-b-list-768x1024.png) · [C](../artifacts/screenshots/concept-c-list-768x1024.png) | [A](../artifacts/screenshots/concept-a-list-390x844.png) · [B](../artifacts/screenshots/concept-b-list-390x844.png) · [C](../artifacts/screenshots/concept-c-list-390x844.png) |
| Oferta A/B/C | [A](../artifacts/screenshots/concept-a-detail-1440x1000.png) · [B](../artifacts/screenshots/concept-b-detail-1440x1000.png) · [C](../artifacts/screenshots/concept-c-detail-1440x1000.png) | [A](../artifacts/screenshots/concept-a-detail-1920x1080.png) · [B](../artifacts/screenshots/concept-b-detail-1920x1080.png) · [C](../artifacts/screenshots/concept-c-detail-1920x1080.png) | [A](../artifacts/screenshots/concept-a-detail-768x1024.png) · [B](../artifacts/screenshots/concept-b-detail-768x1024.png) · [C](../artifacts/screenshots/concept-c-detail-768x1024.png) | [A](../artifacts/screenshots/concept-a-detail-390x844.png) · [B](../artifacts/screenshots/concept-b-detail-390x844.png) · [C](../artifacts/screenshots/concept-c-detail-390x844.png) |

## Niedociągnięcia i poprawki

| Wykryte | Poprawka i dowód |
|---|---|
| Domyślna lokalizacja ucięta w A/B/C przy 320 px i w C przy 1181 px | Jedna kolumna pól do 350 px, wcześniejsze przejście C na układ dwukolumnowy. Trzy regresje mierzą szerokość tekstu i dokumentu. |
| Filtr ceny dopuszczał zapis `5e2` i gubił go po przeładowaniu | Normalizacja przez wartość liczbową przed zapisem URL. Test zachowuje wartość `500` i tę samą liczbę wyników. |
| Testy lokalne mogły użyć istniejącego serwera, a uruchomienie z CI konkurowało o port 4173 | Testy zawsze uruchamiają własny serwer na 4174. Szablon dopuszcza port alternatywny, a zrzuty sprawdzają origin i prefiks z konfiguracji. |
| Brak jawnego testu HTTP prefiksu i raportu maszynowego CI | Dodano kontrolę przekierowania, typu treści, blokady indeksowania i zachowania ścieżek. CI zapisuje także JSON obok raportu HTML, śladów i PNG. |
| Kryteria odbioru integracji i kontraktu AZ.pl wymagały doprecyzowania | Uzupełniono scenariusze PSP, stany zgód i kontekstu AdSense oraz kartę dowodów dla AZ.pl. |

## Rzeczywiste wyniki i granice

| Próba | Rezultat |
|---|---|
| `npm ci` z lockfile i Playwright uruchomiony z `CI=true` | 69 zaliczonych w 42,0 s, 0 nieudanych, 0 pominiętych i 0 niestabilnych. Użyto Node.js 24.22.3, Playwright 1.65.2 i systemowego Chromium 156. Wygenerowano raport HTML, JSON i komplet PNG także w ścieżkach skonfigurowanych dla workflow. |
| Podział testów | 19 dotychczasowych ścieżek, 9 kontroli axe WCAG 2.0/2.1 A/AA, 36 widoków do zrzutów i 5 nowych regresji. |
| PNG | Ponownie zapisano i odczytano 39 PNG. Wymiary wszystkich 36 zrzutów viewportowych zgodne z macierzą, 3 pełne strony mają szerokość 1440 px. |
| `actionlint` 1.7.11 i `npm audit` | Walidacja workflow zakończyła się poprawnie. Audyt zależności npm zgłosił 0 podatności. |
| GitHub Actions | Lokalne uruchomienie konfiguracji CI i kontrola YAML. Zdalnego przebiegu nie ma do potwierdzenia, ponieważ `origin` nie ma gałęzi. |
| Inne silniki, AZ.pl i integracje | Firefox i WebKit pozostają poza wykonanym przebiegiem. Wymogi hostingu, import, produkcyjny CRON, zapłata, AdSense oraz emisja pozostają do potwierdzenia w odpowiednich etapach. |

Polecenie odtwarzające przebieg CI w bieżącym środowisku

```bash
CI=true WARSAW_SCREENSHOTS_DIR=test-results/screenshots PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH=/usr/bin/chromium npm test
```

**Gotowość do Etapu 02.** Materiały są gotowe do wyboru. Etap 02 może ruszyć po decyzji właściciela o kierunku A, B lub C. Obejmuje tokeny, bibliotekę komponentów, stany formularzy i produktów, warianty responsywne, dostępność oraz reguły reklam. Weryfikacja oficjalnych danych AZ.pl i pakietu jest wymagana przed Etapem 03. [Plan etapów](ROADMAP.md)
