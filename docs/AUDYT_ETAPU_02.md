# Audyt Etapu 02

Koncepcja D powstała jako odrębny prototyp do odbioru. Obejmuje 40 widoków i bibliotekę komponentów, wspólne tokeny, formularze i stany oraz warianty z reklamą i bez kampanii. Wymogi hostingu i kolejność prac pozostają w kontraktach Etapu 01. [Mapa widoków](DESIGN_FINAL.md) · [Biblioteka](COMPONENT_LIBRARY.md) · [Reklama](AD_PLACEMENTS.md)

## Kontrola wizualna

| Widok | Wniosek |
|---|---|
| Główna | Wyszukiwarka i kategorie poprzedzają widoczną część pierwszych ofert. Różnice Warszawy podkreślają panorama i znak, przy ograniczonej wysokości hero. Baner znajduje się za ofertami. |
| Wyniki i oferta | Siatka zachowuje skalę zdjęć, cena i parametry są odrębne. Reklama natywna zaczyna się po pełnych rzędach w domyślnych układach listy, a baner 728 × 90 kończy listę. Na telefonie kontakt i cena są przed galerią także w kolejności fokusu. |
| Firmy, dodawanie i płatność | Karty firm i szybkie akcje łączą się z formularzami. Na małych szerokościach podsumowania i panele przechodzą do jednej kolumny. |
| Kampania i administracja | Panele używają hierarchii nagłówków, metryk, podpisanych tabel, statusów i wykresów. Nawigacja może przewijać się w obrębie komponentu. |
| Wariant bez kampanii | Brak slotów w DOM głównej i wyników, a siatka ma miejsce zwolnione przez boczną reklamę. |

W pierwszej iteracji zrzuty ujawniły wejście tytułu na zdjęcie przy 390 px i samotną kartę przed reklamą natywną na desktopie. Zmieniono kadr i miejsce reklamy. Listy zachowują większy priorytet ofert dzięki przesunięciu banera 728 × 90 i relokacji 300 × 600. Pierwsza próba budżetu zasobów przekroczyła 800 kB. Wersja końcowa używa mniejszej panoramy mobilnej i pochodnych obrazów kart. Pierwszy przebieg GitHub Actions ponownie przekroczył budżet (911 459 B). Utrzymano próg i zoptymalizowano także obrazy firm, poradników oraz tła reklam. [Zrzuty po poprawkach](../artifacts/design-final/README.md)

## Odtworzenie testów

```bash
npm ci
npx playwright install chromium
CI=true WARSAW_SCREENSHOTS_DIR=test-results/screenshots WARSAW_DESIGN_FINAL_DIR=artifacts/design-final npm test
```

W instancji Codex wykorzystano systemowy Chromium przez `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH=/usr/bin/chromium`. Macierz 41 widoków, licząc bibliotekę, obejmuje szerokości 320, 390, 768, 1280 i 1920 px. Sprawdza H1, zasoby i żądania pod prefiksem, dekodowanie bitmap, lokalny font, brak poziomego przepełnienia dokumentu oraz widoki z axe. Dodatkowe przypadki obejmują klawiaturę, działające wejścia, wyszukiwanie i filtr ceny, galerię, fokus dialogów, ulubione, formularz, brak kampanii i pierwsze wejście.

| Kontrola | Zakres |
|---|---|
| Playwright | 116 zaliczonych, w tym 47 dla D i 69 regresji A–C. Rozszerzony test przejścia do treści z katalogu uruchomiono dodatkowo osobno dla wszystkich 40 widoków. |
| Artefakty D | 26 PNG na urządzenia 1920 i 390 px. Strony główne w dwóch stanach obejmują całą stronę, a pozostałe zrzuty prezentują pierwszy ekran. |
| Dostępność | 53 przebiegi axe dla D, pomiary kontrastu ośmiu par tokenów i wybrane przypadki klawiatury. Prototyp pozostaje do pełnego audytu WCAG 2.2 AA z technologiami asystującymi. |
| Wydajność | Lokalny Chromium, brak throttlingu. Test porównuje skompresowane rozmiary pobranych zasobów, widoczność pierwszej karty i krótkookresowy CLS. Po optymalizacji oddzielna próba z wymuszonym wczytaniem wszystkich obrazów głównej pobrała 461 144 B przy 390 px i 563 200 B przy 1920 px. Próba z normalnym ładowaniem pobrała odpowiednio 266 518 B i 461 866 B, a CLS wyniósł 0,000 na obu szerokościach. Bramka prototypu to mniej niż 800 kB i CLS < 0,1. To pomiar lokalny i nie zastępuje wartości terenowych CWV. |
| GitHub Actions | Workflow uruchamia tę samą macierz, publikuje raport i oba zestawy artefaktów. Stan zdalnej próby dostępny przy PR. |

## Granice i decyzje przed kolejnym etapem

Mapa ma pozycje demonstracyjne. Formularze, płatności, raporty i działania paneli są prezentacją interfejsu. Logika produkcyjna, sesje i prawdziwe dane będą przedmiotem dalszych etapów. W produkcji pozostaje do weryfikacji geokodowanie, rzeczywiste parametry AZ.pl, CMS i wymogi prawne. CMP i AdSense wymagają odrębnych testów po integracji. Próba objęła Chromium. Firefox, WebKit i audyt na fizycznych urządzeniach pozostają otwarte.

Materiały są gotowe do odbioru koncepcji D przez właściciela. Start Etapu 03 wymaga akceptacji D i potwierdzenia infrastruktury. [Harmonogram](ROADMAP.md) · [Warunki AZ.pl](HOSTING_AZ_PL.md)
