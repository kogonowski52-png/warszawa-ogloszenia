# System wizualny Warszawa Usługi

Koncepcja D · Warsaw Marketplace Premium jest roboczą podstawą Etapu 02 skierowaną do odbioru. [Projekt D](DESIGN_FINAL.md) · [Tokeny i biblioteka](COMPONENT_LIBRARY.md) · [Reklama](AD_PLACEMENTS.md)

## Archiwum Etapu 01

Przegląd koncepcji znajduje się w [prototypes/index.html](../prototypes/index.html). Wszystkie trzy pokazują tę samą ofertę kontrolną, lokalizacje i kategorie. Porównaj pierwszą decyzję użytkownika, czytelność karty w wynikach, hierarchię kontaktu i fotografii oraz położenie reklamy. Właściciel polecił opracować nową koncepcję D, czerpiąc z zalet A, B i C.

| Koncepcja | Układ i charakter | Typografia | Powierzchnie i akcje |
|---|---|---|---|
| A · Modern Marketplace | Jasny kafel z szukaniem i dużym zdjęciem ulicy, otwarta nawigacja ikonami, siatka czterech wyróżnionych ofert, duża galeria przed decyzją kontaktu. | Manrope, tytuł wagi 800, zwarta interlinia i ściślejszy tracking głównego nagłówka. | Tło `#ffffff`, tekst `#172620`, akcja `#c9ef72` z ciemnym tekstem, akcent zielony `#254930`. Miękkie narożniki zarezerwowane dla kart i wyszukiwarki. |
| B · Metropolitan Warsaw | Całopasmowa panorama miasta, nawigacja wydawnicza i rubryka kategorii obok ogłoszeń, lista wierszowa i tytuł oferty przed galerią. | Playfair Display na nagłówkach, Manrope na tekstach i kontrolkach. | Granat `#13243e`, podkład `#f8f6f1`, akcja czerwona `#ad2935`, granatowe pola informacji. Cienkie reguły i mocne krawędzie. |
| C · Commercial Premium | Trzy kolumny w otwarciu, z menu branżowym, wyszukiwaniem i powierzchnią reklamową. Równolegle promowane i najnowsze oferty. Gęstsza lista, decyzja cenowa i kontakt przed galerią w szczegółach. | Barlow Condensed do nagłówków, Manrope w treści. | Kość słoniowa `#f7f4ed`, śliwkowy grafit `#2c2031`, mosiądz `#f2c582`, zarezerwowane pole reklamy. Silna hierarchia ról. |

## Przewodnik komponentów

- Karty pokazują kategorię, tytuł, cenę z jednostką, lokalizację, działanie obserwowania i jasną etykietę promocji. W ogłoszeniach bez ceny rozróżnić „Do uzgodnienia”, „Oddam za darmo” i „Zamienię”. Obraz zachowuje proporcje, placeholder ma rozmiar końcowego układu.
- Nagłówek daje dostęp do przeglądania, firm, zleceń i dodawania. Mobilny pasek daje start, szukanie, obserwowane i dodawanie. Długa lista kategorii jest przewijana w obrębie paska. Wersja docelowa testuje 320 px, 200% powiększenia, klawiaturę, safe-area i tryb wysokiego kontrastu.
- Pola wyszukiwania mają etykiety, stan fokusu i stałą akcję. Filtry są oddzielnym panelem, mobilnie zwijane. Sortowanie, widok siatki/listy, wyniki, błąd walidacji i stan pusty mają czytelne teksty i ogłaszane zmiany. Widok mapy planowany w Etapie 06.
- Galeria ma podpisy, miniatury, widoczny wybór, alternatywy, klawiaturę i czytelną cenę poza zdjęciem. Przy otwartym dialogu fokus pozostaje w dialogu, po zamknięciu wraca do wyzwalacza. Powiadomienia i błędy są czytelne bez polegania na kolorze.
- Uzgodnić tokeny dla typografii, kroku odstępów, narożników, kontrastu, światła i gęstości. Prototypy używają bazowych reguł z `shared/base.css` i osobnych motywów. Docelowy system będzie obejmował także panel SaaS, formularze i tabele, wykresy z opisami, e-mail, sloty reklam, stany pusty, ładowanie, błąd, brak zgody, blokada i offline.
- Zmiana układu zachowuje kolejność klawiatury. CTA akcji krytycznych rozróżniają intencje. Reklamy mają własną etykietę i miejsce o stabilnym rozmiarze. Preferencja ograniczonego ruchu ma obowiązywać w interaktywnych animacjach.

## Pochodzenie i możliwość wykorzystania materiałów

| Zasób lokalny | Pochodzenie i warunki |
|---|---|
| `prototypes/concept-*/logo.svg`, per koncepcja | Oryginalna geometria i układ słów utworzone na potrzeby projektu. Brak użycia znaków OLX, Allegro i innych marek. Weryfikacja dostępności oznaczenia przed rejestracją i komercyjnym użyciem. |
| `prototypes/shared/icons.js` | Wektory UI narysowane na potrzeby prototypów z użyciem elementarnych kształtów i ścieżek. |
| `a-city.webp`, `b-city.webp`, `c-studio.webp` | Obrazy wytworzone dla projektu narzędziem OpenAI ImageGen. Warszawskie sceny są ilustracyjne. Zamiana na wybrane fotografie przed produkcją wymaga sprawdzenia licencji i wizerunku. |
| Zdjęcia kart, firm i poradników w `prototypes/shared/images/` | Dwa zestawy ImageGen wycięte na pojedyncze kadry i zakodowane w WebP. Fikcyjne oferty i wizerunki służą ocenie prototypu. |
| Manrope, Playfair Display i Barlow Condensed | WOFF2 Latin i Latin Extended z Fontsource 5.3.0, Barlow Condensed 700. SIL Open Font License 1.1. Kopie licencji i informacji o autorach znajdują się w `prototypes/shared/fonts/OFL-*.txt`. |

Zgodnie z warunkami OpenAI prawa do wygenerowanych wyników przysługują użytkownikowi w zakresie dozwolonym prawem. Wygenerowane obrazy mogą być niewyłączne. Pliki są serwowane lokalnie i oznaczone kontekstem demonstracyjnym. [Warunki OpenAI](https://openai.com/policies/terms-of-use/) · [Fontsource](https://github.com/fontsource/fontsource) · [SIL OFL](https://openfontlicense.org/)

## Komponenty Blade w Etapie 03

Koncepcja D została zaakceptowana jako baza implementacji w PR #1 na commicie `c6fd917`. Laravel używa granatu, błękitu, czerwonego pin-a, lokalnego Manrope, panoramy Warszawy i znaku z dopasowanym obszarem SVG. Na stronie głównej najnowsza oferta występuje w jednym bloku. Gdy import zawiera tylko słowniki, strona pokazuje działający katalog i stan pusty.

- `x-layouts.public`, `x-site.header` i `x-site.footer` renderują publiczną nawigację. Na telefonie działa dolny pasek, a dłuższa lista lokalizacji rozwija się na żądanie.
- `x-market.search-form` i `x-market.filters` współpracują z walidowaną stroną wyników. Desktop ma filtr boczny, telefon natywny dialog sterowany lokalnym Alpine CSP.
- `x-market.card`, `x-ui.button`, `x-ui.breadcrumb`, `x-ui.notice` i `x-ui.empty` używają rzeczywistych danych, atrybutów semantycznych i wspólnej skali. Brak kreacji pomija `x-ui.ad-slot`.
- `x-layouts.admin` renderuje niezależny układ z menu operacyjnym i konfiguracyjnym. `x-layouts.account` składa układ profilu. Panele pokazują aktualne dane za bramką autoryzacji.

[Projekt D](DESIGN_FINAL.md) · [Zrzuty i audyt](AUDYT_ETAPU_03.md)
