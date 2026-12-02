# Filtry i sortowanie

Adres `/ogloszenia/szukaj` przyjmuje frazę, gałąź kategorii i lokalizacji, rodzaj oferty, cenę i sposób podania ceny, stan, datę, typ konta, zdjęcia, weryfikację firmy, kontakt i dostępność. Zasięg można zawęzić dzielnicą lub rozszerzyć o promień. Parametry aktywnej kategorii dobierają opcje, zakresy, jednostki i zależności.

Wiele wartości tego samego pola tworzy wybór OR. Odrębne pola łączą się przez AND. Zakresy uwzględniają wspólną część przedziałów. Walidator odrzuca nieznane klucze oraz wartości zależne od innej marki. Ceny finansowe trafiają do zapytań w groszach. Cena za metr korzysta z dodatniej powierzchni. Sortowanie ceny umieszcza ogłoszenia bez ceny na końcu.

Filtry pozostają w URL. Każdy znacznik pozwala usunąć kryterium. Fasety pochodzą z jednego odczytu grupującego i działają w granicach bieżącego zestawu. Próbka do 2500 ofert i maksymalnie osiem pól ograniczają koszt. Przekroczenie budżetu oznaczane jest w interfejsie. W trakcie uzupełniania indeksu faset wcześniejsze oferty mogą pojawiać się na liście przed wliczeniem do agregatu. [Silnik](SEARCH_ENGINE.md)
