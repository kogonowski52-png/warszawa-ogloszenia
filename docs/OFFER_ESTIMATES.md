# Kosztorys w ofercie

Każda pozycja zawiera jednostkę, ilość z dokładnością do trzech miejsc po przecinku i cenę jednostkową w groszach. Wartość pozycji jest wynikiem `intdiv(ilość_w_tysięcznych × cena_gr + 500, 1000)`. Dodatnie połówki grosza są zaokrąglane w górę. Suma wierszy odejmuje grupę rabatów, a wynik musi być nieujemny i mieścić się w limicie systemu.

Kosztorys sumuje robociznę, materiały, transport, pozostałe pozycje i rabaty. Przy cenie stałej podana kwota musi być zgodna z sumą. Cena przedziałowa pozostaje odrębną deklaracją. Stawki VAT wskazuje firma jako informację, a tryb brutto albo netto dotyczy całej wyceny. Obliczenia nie uruchamiają fakturowania ani rozliczeń pieniężnych.

Klient drukuje kosztorys z widoku danej wersji. Dostęp wymaga sesji właściciela zlecenia. Widok wydruku ukrywa nawigację i przyciski.
