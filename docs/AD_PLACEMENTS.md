# Powierzchnie reklamowe koncepcji D

Wariant z kampaniami jest domyślny. Przełącznik na stronie głównej przekazuje `reklamy=0` do wszystkich kolejnych widoków. W tym wariancie pomijane są elementy slotów, prawa kolumna wyników i oznaczenia treści sponsorowanych. Promowanie pojedynczych ogłoszeń pozostaje odrębnym produktem.

| Format | Umieszczenie w D | Warunki |
|---|---|---|
| 970 × 250 | Główna po najnowszych ofertach | Desktop i szeroki kontener. Lokalna kreacja stolarska. |
| 728 × 90 | Lista pod wynikami i paginacją | Ekran mieszczący pełny format. |
| 300 × 250 | Lista, osobna prawa kolumna wyników | Desktop. |
| 336 × 280 | Biblioteka komponentów i opcja kreatora | Wypróbowanie pełnej kreacji na desktopie. Produkcyjne umieszczenie zgodnie z kontraktem reklam. |
| 300 × 600 | Strona lokalizacji, po ofertach i lokalizacjach | Desktop, kreacja kwiaciarni. |
| 320 × 100 | Mobilna główna po ofertach | Przy kontenerze co najmniej 320 px. Ma własny tekst i akcję. |
| Natywna | Po szóstej karcie listy | Osobne pole, stały rozmiar i widoczna etykieta. |
| Firma, kategoria, artykuł sponsorowany | Blok firm, megamenu, poradniki | Semantyczna etykieta i wskazanie demonstracji. |

Reklamy własne używają lokalnych obrazów i fikcyjnych kreacji przypisanych do demonstracyjnych ofert. Żądania reklamy mają w produkcji uwzględnić status kampanii, treści, zgodę i wyłączenie. Wymiary ustala się przed osadzeniem kreacji. Brak kampanii przy pierwszej odpowiedzi daje wariant bez slotu, a opóźniona odpowiedź dostawcy korzysta z zarezerwowanego wymiaru i zastępstwa. Za mała powierzchnia oznacza dopasowany wariant albo pominięcie slotu. [Kwalifikacja i CMP](ADVERTISING.md)

AdSense jest planowanym źródłem. Produkcja wymaga właściwej CMP dla docelowych użytkowników i kwalifikacji kontekstu. Zmiana zgody, polityki treści lub awaria dostawcy ma test z właściwym stanem układu. [Plan Etapów 12 i 13](ROADMAP.md)
