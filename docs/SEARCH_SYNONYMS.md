# Język polski i synonimy

Fraza jest składana do małych znaków ASCII. Łączniki i spacje normalizuje się w ten sam sposób. Słownik redakcyjny mapuje między innymi `auto`, `samochod`, `przeprowadzki`, `elektryk`, `klimatyzacja` oraz kilka typowych pomyłek. Grupy Boolean FULLTEXT rozwijają wybrane prefiksy. Wielowyrazowe zamienniki pozostają frazami. Dwa znaki kodu marki albo modelu w dłuższym zapytaniu korzystają z dodatkowych tokenów dokumentu.

Dopasowania wykorzystują kolację MySQL 8 i domyślną konfigurację FULLTEXT. Wersja jest przewidziana dla współdzielonego hostingu. Słownik ogranicza zakres ekspansji. Dowolna korekta literówek i pełna fleksja pozostają poza tym zestawem. Administrator rozbudowuje podpowiedzi i synonimy w panelu. [Silnik](SEARCH_ENGINE.md)
