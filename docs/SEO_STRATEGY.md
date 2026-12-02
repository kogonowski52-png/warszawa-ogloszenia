# SEO lokalne

Strony docelowe obejmują korzenie i aktywne podkategorie, wszystkie 18 dzielnic, dobrane miejscowości podwarszawskie oraz kuratorowane połączenia kategorii i miejsca. Taksonomia i nazwy pochodzą ze wspólnego słownika. [Kategorie i lokalizacje](CATEGORIES.md)

## Adresy i indeksowanie

| URL pod `/ogloszenia/` | Traktowanie |
|---|---|
| `k/uslugi`, `k/elektryka` | Zatwierdzona kategoria z własnym opisem i ofertami, canonical do siebie. Przejrzysta ścieżka kategorii pokazuje hierarchię niezależnie od slugu. |
| `w/mokotow`, `w/piaseczno` | Zatwierdzona lokalizacja z treścią lokalną, liczbą aktualnych ofert i odsyłaczami. |
| `k/elektryka/w/mokotow` | Indeksuj po kwalifikacji i ręcznej kontroli intencji. Strony niezatwierdzone pozostają użyteczną ścieżką przeglądania z `noindex`. |
| `o/{public_id}/{slug}`, `firma/{public_id}/{slug}` | Publiczna dostępna treść z własnym kanonicznym URL. Po zmianie slugu 301 na nowy, dla usuniętej treści status 404 lub 410 i usunięcie z sitemap. |
| `szukaj?q=…`, filtr odległości, mapa, porównanie | Stan użytkownika, `noindex,follow`. Canonical do stabilnej, znormalizowanej reprezentacji tej treści lub pominięty przy braku reprezentacji. |
| Sortowanie i parametry śledzenia | Usuwaj parametry śledzenia z canonical. Sortowanie, widok siatki/listy i zduplikowane parametry kanonikalizuj tylko do równoważnego zestawu. Filtry zmieniające zestaw mają własne `noindex` lub zatwierdzoną stronę kuratorowaną. |
| Konto, podgląd, admin, koszyk, webhook | Kontrola uwierzytelnienia i dostępu; brak sitemap, statusy i nagłówki zgodnie z kontraktem. |

Publiczne strony docelowe wymagają realnych aktywnych ofert, użytecznej własnej treści i zgodności z polityką. Wyjściowy próg do przetestowania to co najmniej 8 aktywnych ofert danego połączenia i stabilność podaży przez 14 dni. Wąskie zaakceptowane przypadki mają ręczną decyzję zapisaną w panelu. Progi i limit budżetu crawl pozostają konfigurowalne. Okres niedostatecznej podaży uruchamia przegląd i ewentualne wycofanie z indeksu i mapy. Paginacja ma własne canonical, linki HTML i jasne granice numerów. Niewłaściwe wartości dostają 404 zamiast tworzenia nieskończonych kombinacji.

## Metadane, sitemap i przekierowania

- Blade renderuje jeden tytuł, description, H1, breadcrumbs, Open Graph i jawny canonical zgodny z absolutnym URL HTTPS. Meta i OG mogą być edytowane w panelu z walidacją pustych wpisów i podglądem. Opis generowany z nazwy kategorii i lokalizacji wymaga jakości i naturalnej polszczyzny.
- Dane strukturalne: `BreadcrumbList` dla ścieżek, `LocalBusiness` dla kwalifikującej się firmy z publicznymi danymi, `JobPosting` dla aktualnych ofert pracy spełniających wymagania Google, `Product/Offer` wyłącznie dla adekwatnej treści. Brak ocen, cen lub dostępności odtworzonych z przykładów. [Google Search Central](https://developers.google.com/search/docs/appearance/structured-data/search-gallery)
- `/ogloszenia/sitemap.xml` indeksuje mapy kategorii, lokalizacji, firm, ofert i poradników budowane porcjami. Zawierają aktywne kanoniczne URL 200 z rzeczywistym `lastmod`. Publikacja atomowa po walidacji XML, limit awaryjny 10 000 URL na plik i 10 MB. Aktualizacja po moderacji, wygaśnięciu i zmianie ścieżki.
- Linkowanie wewnętrzne przez nav, breadcrumbs, dzielnice, podobne oferty i poradniki. Zmiana slugu zapisuje 301 wewnątrz prefiksu, z kontrolą pętli, bez otwartych przekierowań. Unikać automatycznego 301 wszystkich usuniętych ofert na główną.
- Google pobiera reguły robots z `/robots.txt` danej domeny. Portal przygotuje sekcję dla właściciela domeny i sprawdzi bieżący plik w read-only. `/ogloszenia/robots.txt` samodzielnie nie zarządza crawlerami Google w domenie. Portal wysyła `noindex` na właściwych trasach i przesyła sitemap przez zweryfikowaną usługę URL-prefix w GSC. Konflikt zasad w katalogu głównym wymaga decyzji właściciela domeny, bez wdrażania zmian do aplikacji głównej. [Zasady robots.txt Google](https://developers.google.com/search/docs/crawling-indexing/robots/robots_txt)

## Pomiar po uruchomieniu

Śledzić indeksowanie i błędy w GSC dla podkatalogu, parametry kampanii i redirect loop w obserwacji serwera. Google Analytics uruchamiać według dozwolonych zgód, z eventami bez danych osobowych i bez pełnych fraz użytkownika. Zabezpieczyć LCP przez SSR, preładowanie krytycznego obrazu w stosownych widokach, oszczędne fonty, małe responsywne formaty i jawne rozmiary. Skrypty map, analiz, AI i reklam odroczyć względem funkcji podstawowej. [Budżety i pomiar](TESTING.md)
