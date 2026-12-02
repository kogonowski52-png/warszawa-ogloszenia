# Warsaw Marketplace Premium

Koncepcja D to kierunek Etapu 02 wybrany przez właściciela do opracowania. Odbiór gotowych makiet wymaga osobnej decyzji. Widoki działają pod `/ogloszenia/concept-d/` jako statyczny prototyp z lokalnymi danymi demonstracyjnymi.

## Kierunek

Granat spaja nawigację, tekst i stopkę. Niebieski oznacza akcję, a warszawska czerwień akcentuje znak i lokalizację. Oryginalny znak SVG łączy zarys warszawskiej wieży i linię Wisły. W nagłówku działają megamenu, nawigacja, lokalizacja, ulubione, wiadomości, konto i dodawanie. Kompaktowy blok powitalny kończy się wyszukiwarką obsługującą frazę, branżę i dzielnicę.

Na ekranie 1920 × 1080 i 390 × 844 co najmniej część pierwszej karty jest widoczna przed przewinięciem. Po ofertach wyróżnionych i najnowszych pokazujemy usługi, firmy, zlecenia, odrębne branże, lokalizacje, poradniki, informacje biznesowe i newsletter. Mobilnie kolejność zmienia także szczegóły oferty. Cena i kontakt wyprzedzają galerię, a nawigacja została przeniesiona do dolnego paska.

## Mapa 40 widoków

Każdy identyfikator działa jako parametr `widok` w `/ogloszenia/concept-d/index.html`. Stopka zawiera rozwijany spis. Biblioteka komponentów jest dodatkowym widokiem `komponenty`.

| Obszar | ID i zawartość |
|---|---|
| 01–07 · Rynek | `start` główna, `lista` ogłoszenia, `oferta` szczegóły, `kategorie` kategorie i podkategorie, `dzielnica` lokalizacja, `szukaj` wyniki, `mapa` pozycje i lista ofert. |
| 08–11 · Firmy i zlecenia | `firmy` katalog, `firma` profil, `zlecenia` giełda, `zlecenie` szczegóły zlecenia. |
| 12–16 · Oferta i konto | `dodaj`, `edytuj`, `logowanie`, `rejestracja`, `konto`. |
| 17–22 · Obsługa konta | `moje` ogłoszenia użytkownika, `ulubione`, `wiadomosci`, `powiadomienia`, `statystyki`, `panel-firmy`. |
| 23–27 · Sprzedaż | `cennik`, `pakiety`, `abonamenty`, `platnosc` podsumowanie i wybór metody, `zamowienia`. |
| 28–30 · Reklamodawca | `reklamodawca` panel, `kampania` formularz z kreacją, `raport-kampanii`. |
| 31–34 · Treść i pomoc | `poradniki`, `artykul`, `pomoc`, `kontakt`. |
| 35–40 · Administracja i stany | `admin`, `moderacja`, `admin-reklamy`, `admin-uzytkownicy`, `finanse`, `bledy`. |

Karty kategorii korzystają ze wspólnej hierarchii, z wyróżnieniem parametrów powierzchni i pokoi, dojazdu i wyceny, rocznika i paliwa, rodzaju zatrudnienia oraz stanu produktu. Etykieta weryfikacji jest widoczna przy oznaczonych firmach z zestawu demonstracyjnego. Widoki listy oferują filtr ceny, frazę, wybór lokalizacji, format listy i siatki oraz paginację. Kontakt, moderacja, szkic, płatność i kampania pokazują przebieg w przeglądarce. Ulubione korzystają z lokalnego magazynu tego prototypu. Mapa jest schematem z dostępną listą odpowiedników, przykładowymi punktami i bez geolokalizacji użytkownika.

## Materiały i wdrożenie

Panorama Warszawy została wygenerowana jako ilustracja w Etapie 02 i przygotowana w lokalnym WebP. Zdjęcia kart i Manrope pochodzą z archiwalnych lokalnych assetów, z ewidencją w [DESIGN_SYSTEM](DESIGN_SYSTEM.md). Mapa i logo są lokalnymi SVG. Prototyp działa w statycznym katalogu. Produkcja pozostaje ukierunkowana na Blade, PHP 8.4 / Laravel 13 po weryfikacji i MySQL na AZ.pl.

[Komponenty](COMPONENT_LIBRARY.md) · [Powierzchnie reklamowe](AD_PLACEMENTS.md) · [Zrzuty](../artifacts/design-final/README.md)
