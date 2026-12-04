# Ceny i obliczenia

Ceną wejściową jest brutto w całkowitych groszach PLN. Aktywna wersja ceny wiąże SKU, wersję podatku i czas obowiązywania. Warianty mogą być przypisane do kategorii, rodzaju konta i pakietu firmy. Pierwszeństwo ma wersja z większą liczbą pasujących ograniczeń, potem z późniejszym początkiem i wyższym ID.

Brutto pozycji to ilość razy cena jednostkowa pomniejszona o rabat. Netto wynika z dzielenia brutto przez `1 + stawka`, zaokrąglonego do grosza w połowie w górę. VAT jest różnicą brutto i netto. Suma zamówienia to suma pozycji. Rozdział rabatu o ustalonej kwocie odbywa się proporcjonalnie po dostępnych brutto, z rozliczeniem reszty na ostatnich pozycjach. Rabaty łączone są naliczane w kolejności znormalizowanych kodów.

Dla wartości 1 230 gr przy 23% podstawa wynosi 1 000 gr, a podatek 230 gr. Przy kwocie zwrotu 615 gr jego korekta wyniesie −500 gr netto i −115 gr podatku. Częściowe zwroty są rozdzielane na kolejne pozycje według kolejności zamówienia i kumulowane przed wyznaczeniem różnicy podatku.

Sklep pokazuje cenę podstawową tam, gdzie jest dostępna. Koszyk i checkout pokazują wyliczoną cenę dla wybranego celu. Do uruchomienia konsumenckiej kampanii obniżkowej potrzebna jest weryfikacja prezentacji najniższej ceny z właściwego okresu i zakresu promocji.

[Kupony](COUPONS.md) · [Podatek](TAX_CONFIGURATION.md)
